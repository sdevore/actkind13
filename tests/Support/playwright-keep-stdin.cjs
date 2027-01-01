/*
 * Pest starts `playwright run-server` with stdin closed, and Playwright 1.66 exits when that happens, so every
 * browser test fails with "the process is not running". Ignore that one listener. Delete this file, and the
 * NODE_OPTIONS lines in tests/Pest.php, once Pest or Playwright no longer need it.
 */
if (process.argv.includes('run-server')) {
    const on = process.stdin.on;

    process.stdin.on = function (event, listener) {
        return event === 'close' ? this : on.call(this, event, listener);
    };
}
