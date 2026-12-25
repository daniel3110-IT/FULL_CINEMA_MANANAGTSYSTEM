<?php
/**
 * Minimal TCP forwarder used by the CINEHAUS E2E suite.
 *
 * The dev Docker stack only exposes OpenLDAP (ldap:389) on the internal
 * Compose network, so the host / sandbox cannot reach it directly.  This
 * script is run inside a small helper container (network `cinemagsys_integration`,
 * image php:8.5-apache, port published 127.0.0.1:3389 -> 389) and forwards raw
 * TCP bytes to the `ldap` service so `ldap3` can bind from the test runner.
 */
$srv = @stream_socket_server('tcp://0.0.0.0:389', $errno, $errstr);
if (!$srv) {
    fwrite(STDERR, "listen failed: $errstr\n");
    exit(1);
}
fwrite(STDERR, "ldap proxy listening on :389 -> ldap:389\n");
while (true) {
    $client = @stream_socket_accept($srv, 300);
    if (!$client) {
        continue;
    }
    $upstream = @stream_socket_client('tcp://ldap:389', $en, $es, 5);
    if (!$upstream) {
        @fclose($client);
        continue;
    }
    @stream_set_blocking($client, false);
    @stream_set_blocking($upstream, false);
    $open = true;
    while ($open) {
        $read = [$client, $upstream];
        $write = null;
        $except = null;
        if (@stream_select($read, $write, $except, 30) === false) {
            break;
        }
        if (!$read) {
            continue;
        }
        foreach ($read as $sock) {
            $data = @fread($sock, 8192);
            if ($data === '' || $data === false) {
                if (@feof($sock)) {
                    $open = false;
                    break;
                }
                continue;
            }
            $dest = ($sock === $client) ? $upstream : $client;
            if (@fwrite($dest, $data) === false) {
                $open = false;
                break;
            }
        }
    }
    @fclose($client);
    @fclose($upstream);
}
