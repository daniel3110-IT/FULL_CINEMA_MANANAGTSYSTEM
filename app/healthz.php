<?php

/**
 * Rev. 89: lightweight container healthcheck endpoint.
 *
 * Independent of the front controller (no router, no session, no DB): answers
 * 200 "ok" as soon as Apache + mod_php serve requests. Fixes the
 * "running · unhealthy" state of the cinemagsys-cinema-control container (:8100),
 * where the former `curl http://localhost/` probe hit the route guard /
 * redirect chain instead of a deterministic 200.
 */

declare(strict_types=1);

http_response_code(200);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo 'ok';
