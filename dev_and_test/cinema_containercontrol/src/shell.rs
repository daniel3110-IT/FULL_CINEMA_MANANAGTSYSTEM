//! Interactive container shell via pty (Rev. 86, Linux/macOS dev workstations).
//!
//! One `docker exec -it <container> sh|bash` shell with a pty bridge.
//! Output chunks are delivered from the reader thread through a callback that
//! the caller forwards into the thread-safe shell log pipeline.

#[cfg(unix)]
mod unix_impl {
    use std::os::fd::{FromRawFd, RawFd};
    use std::os::unix::process::CommandExt;
    use std::process::{Command, Stdio};
    use std::sync::atomic::{AtomicBool, Ordering};
    use std::sync::Arc;
    use std::thread;

    pub struct ShellSession {
        master: RawFd,
        pid: i32,
        alive: Arc<AtomicBool>,
        closed: Arc<AtomicBool>,
    }

    /// exec argv that prefers bash and falls back to sh inside the container.
    pub fn container_argv(container: &str) -> Vec<String> {
        let inner = "command -v bash >/dev/null 2>&1 && exec bash || exec sh";
        vec![
            "docker".into(),
            "exec".into(),
            "-it".into(),
            container.to_string(),
            "sh".into(),
            "-c".into(),
            inner.into(),
        ]
    }

    impl ShellSession {
        pub fn open(
            container: &str,
            on_output: impl Fn(String) + Send + 'static,
        ) -> Result<Self, String> {
            let mut master: libc::c_int = -1;
            let mut slave: libc::c_int = -1;
            let rc = unsafe {
                libc::openpty(
                    &mut master,
                    &mut slave,
                    std::ptr::null_mut(),
                    std::ptr::null(),
                    std::ptr::null(),
                )
            };
            if rc != 0 {
                return Err(format!("openpty failed: {}", std::io::Error::last_os_error()));
            }
            let argv = container_argv(container);
            let slave_out = unsafe { libc::dup(slave) };
            let slave_err = unsafe { libc::dup(slave) };
            let mut cmd = Command::new(&argv[0]);
            cmd.args(&argv[1..]);
            cmd.stdin(unsafe { Stdio::from_raw_fd(slave) });
            cmd.stdout(unsafe { Stdio::from_raw_fd(slave_out) });
            cmd.stderr(unsafe { Stdio::from_raw_fd(slave_err) });
            cmd.env("TERM", "xterm-256color");
            unsafe {
                cmd.pre_exec(|| {
                    libc::setsid();
                    Ok(())
                });
            }
            let mut child = match cmd.spawn() {
                Ok(c) => c,
                Err(e) => {
                    unsafe { libc::close(master) };
                    return Err(format!("failed to start shell: {e}"));
                }
            };
            let pid = child.id() as i32;
            let alive = Arc::new(AtomicBool::new(true));
            let alive_reader = alive.clone();
            thread::spawn(move || {
                let mut buf = [0u8; 4096];
                while alive_reader.load(Ordering::Relaxed) {
                    let mut pfd = libc::pollfd {
                        fd: master,
                        events: libc::POLLIN,
                        revents: 0,
                    };
                    let pr = unsafe { libc::poll(&mut pfd, 1, 250) };
                    if pr < 0 {
                        break;
                    }
                    if pr == 0 {
                        continue;
                    }
                    let n = unsafe {
                        libc::read(master, buf.as_mut_ptr() as *mut libc::c_void, buf.len())
                    };
                    if n <= 0 {
                        break;
                    }
                    let text = String::from_utf8_lossy(&buf[..n as usize]).to_string();
                    on_output(text);
                }
                alive_reader.store(false, Ordering::Relaxed);
                on_output("\r\n[shell exited]\r\n".to_string());
                let _ = child.wait();
            });
            Ok(Self {
                master,
                pid,
                alive,
                closed: Arc::new(AtomicBool::new(false)),
            })
        }

        pub fn active(&self) -> bool {
            self.alive.load(Ordering::Relaxed)
        }

        pub fn send(&self, text: &str) -> bool {
            if !self.active() {
                return false;
            }
            let bytes = text.as_bytes();
            let n = unsafe {
                libc::write(self.master, bytes.as_ptr() as *const libc::c_void, bytes.len())
            };
            n == bytes.len() as isize
        }

        /// Terminate the child process group and release the pty.
        pub fn close(&mut self) {
            if !self.closed.swap(true, Ordering::Relaxed) {
                self.alive.store(false, Ordering::Relaxed);
                unsafe {
                    libc::kill(-self.pid, libc::SIGTERM);
                    libc::close(self.master);
                }
            }
        }
    }

    impl Drop for ShellSession {
        fn drop(&mut self) {
            self.close();
        }
    }
}

#[cfg(not(unix))]
mod stub_impl {
    pub struct ShellSession;

    impl ShellSession {
        pub fn open(
            _container: &str,
            _on_output: impl Fn(String) + Send + 'static,
        ) -> Result<Self, String> {
            Err("shell is only available on Linux/macOS workstations".to_string())
        }
        pub fn active(&self) -> bool {
            false
        }
        pub fn send(&self, _text: &str) -> bool {
            false
        }
        pub fn close(&mut self) {}
    }
}

#[cfg(unix)]
pub use unix_impl::*;
#[cfg(not(unix))]
pub use stub_impl::*;
