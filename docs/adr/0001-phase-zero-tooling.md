# ADR 0001: Phase 0 tooling on Windows

Status: Accepted for local development.

The installed Laravel 13 skeleton uses PHPUnit 12. Pest's current release requires PHPUnit 13; Pest 4 conflicts with the installed PHPUnit and Pao versions. Phase 0 keeps PHPUnit for working tests. Pest installation will be revisited when the test stack is upgraded together.

Horizon requires PHP `pcntl` and `posix`, which are unavailable in the Windows PHP CLI. Docker's Linux PHP image includes both extensions. Horizon will be added and run in Linux in the queue phase.
