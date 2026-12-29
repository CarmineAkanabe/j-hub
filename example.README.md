# Neqstron

![CI](https://github.com/CarmineAkanabe/neqstron/actions/workflows/ci.yml/badge.svg)
![Release](https://img.shields.io/github/v/release/CarmineAkanabe/neqstron)
![Python 3.10+](https://img.shields.io/badge/python-3.10%2B-blue)
![License: MIT](https://img.shields.io/badge/license-MIT-green)

<img src="frontend/public/neqstron-mark.svg" width="64" height="64" alt="Neqstron lynx logo">

**Read-only system and network diagnostics for IT support, written in Python.**

## Download

Grab `neqstron.exe` from the [latest release](https://github.com/CarmineAkanabe/neqstron/releases/latest). No Python needed. Double-click it to open the desktop dashboard, or run it from a terminal for the command-line options below. Windows SmartScreen may warn because the file isn't code-signed; each release includes a SHA-256 checksum.

## Overview

Neqstron is a small diagnostic tool of the kind an IT support technician reaches for when someone says "my computer is slow" or "the internet doesn't work". It collects information about a machine, runs a series of checks, and reports what it found along with a suggested next step.

It is read-only toward your system. It never deletes files, kills processes or changes configuration. Its only writes are its own reports and its own local history.

> **Status:** Neqstron includes a local Vue desktop interface, diagnostic history and trends, and a standalone Windows executable. The interface runs entirely on-device and uses the same read-only diagnostics as the command line.

## What it does today

### System information

OS and version, CPU (physical and logical cores), RAM, uptime and per-disk usage.

### Network diagnostics

The network checks run **bottom-up**, the same way a technician would troubleshoot. Each layer depends on the one below it, so the first failure points at the likely cause.

| Order | Check | What it tests | What a failure usually means |
| ----- | ----- | ------------- | ---------------------------- |
| 1 | Network interfaces | Is there an active adapter with a usable IP address? | No connection, or DHCP failed (self-assigned `169.254.x.x` address) |
| 2 | Default gateway | Is a default route present, and does the router answer ping? | Cable, Wi-Fi or router problem. A silent gateway is only a warning, since some routers ignore ping |
| 3 | Internet (by IP) | Can it open TCP connections to public addresses without using DNS? | The problem is upstream: router WAN side or ISP |
| 4 | DNS resolution | Can it resolve hostnames, with a timeout? | If step 3 passed, DNS is the culprit |

### System health

| Check | Warning | Critical |
| ----- | ------- | -------- |
| Disk space (per disk) | 80% used | 90% used |
| Memory | 80% used | 90% used |
| CPU load (1-second sample) | 85% | 95% |
| Uptime | more than 30 days | - |

It also lists the top processes by memory and by CPU, excluding Neqstron itself.

### Windows services and event log (Windows only)

- **Essential services:** checks a curated list (DHCP Client, DNS Client, Event Log, Firewall, Workstation, RPC, WMI, Print Spooler, Windows Update, BITS) with per-service rules. On-demand services such as Windows Update are only flagged when disabled, because they are normally idle.
- **Event log:** reads Critical and Error events from the System and Application logs for the last 24 hours, groups them, ignores known harmless noise, and explains well-known events in plain language. Disk and file-system corruption events are escalated to `CRITICAL`.

Every check returns a status (`INFO`, `OK`, `WARNING`, `CRITICAL`, `ERROR`), a one-line summary, structured data, and, when something is wrong, a plain-language suggestion.

### Reports

Save the results as a plain-text report for a support ticket, a self-contained HTML report, or a CSV file (one row per check, with timestamp and machine name). The format follows the file extension. All values that come from the inspected machine are escaped, so a hostile process name cannot inject markup or spreadsheet formulas into a report.

### Desktop interface

The Windows executable opens a native dashboard when double-clicked. It provides focused or full diagnostic runs, an expandable view of check results, local run history, metric trends, and light and dark themes. History remains in the local Neqstron database; there is no account or cloud sync.

![Neqstron User Interface](screenshots/ui.png)

## Example output

```text
[INFO] System information: Windows 11, 8 logical cores, 13.9 GB RAM
  Host:     DESKTOP-XXXXXXX
  OS:       Windows 11 (version 10.0.26100)
  ...
[ OK ] Network interfaces: 1 active: Wi-Fi
[ OK ] Default gateway: Gateway 172.16.120.108 replies to ping
[ OK ] Internet connectivity (by IP): Reached 2/2 targets
[ OK ] DNS resolution: Resolved 2/2 names (slowest 38 ms)
[ OK ] Disk space: 2 disk(s) healthy; fullest is C:\ at 42.2% used
[ OK ] Memory: 54.0% of 13.9 GB in use (6.4 GB available)
[ OK ] CPU load: 2.3% average over 1s
[ OK ] Essential services: 10 essential services in the expected state
[ OK ] Event log (errors): 7 errors in the last 24h; top item: ...
```

![Neqstron HTML report](screenshots/report.png)

## Getting started

**Requirements:** Python 3.10 or newer. Windows 10/11 is the primary target.

```bash
git clone https://github.com/CarmineAkanabe/neqstron.git
cd neqstron

python -m venv .venv
source .venv/Scripts/activate      # Git Bash on Windows
# .\.venv\Scripts\Activate.ps1     # PowerShell
# source .venv/bin/activate        # Linux

pip install -r requirements.txt
pip install -e .
```

## Usage

```bash
python -m neqstron                  # run all checks
python -m neqstron --only system    # system information only
python -m neqstron --only network   # network checks only
python -m neqstron --only health    # disk, memory, CPU, uptime, top processes
python -m neqstron --only services  # essential Windows services (Windows only)
python -m neqstron --only events    # recent errors in the Windows event log (Windows only)
python -m neqstron --json           # machine-readable output

# save a report; the format follows the extension: .html, .txt or .csv
python -m neqstron --report reports/file-name.html
python -m neqstron --only health --report reports/file-name.txt

python -m neqstron --save           # run all checks and save the run to local history
python -m neqstron --history        # list recent saved runs
python -m neqstron --trend memory.used_percent   # one metric over time (try: cpu.percent, disk.C:.used_percent)
python -m neqstron --check-updates  # check GitHub for a newer release
python -m neqstron --download-update "$HOME/Downloads/neqstron.exe"  # download and verify; does not install
python -m neqstron --api           # serve the local API and a built frontend until Ctrl+C
```
History is stored in %LOCALAPPDATA%\Neqstron\history.db and keeps the newest 1000 runs. The desktop interface saves each run automatically; on the command line it only saves with --save.
The update check is explicit and requires an internet connection. Downloads are saved only to the path you provide and verified against the release's SHA-256 checksum; Neqstron never replaces the running executable.
The API listens on a loopback address only. `--api-port` changes its port (default `8765`). `POST /api/runs` runs diagnostics and saves the results to local history; `GET /api/runs`, `GET /api/runs/{id}`, `GET /api/metrics`, and `GET /api/metrics/{key}` read them. When a frontend build is present, the API also serves it for production use.

The standalone executable takes the same CLI options (`neqstron.exe --only network`). Started **without** arguments, for example by double-clicking it, it opens the desktop interface. To run CLI diagnostics and save a report, use `neqstron.exe --save --report reports/diagnostics.html` from a terminal.

**Exit codes:** `0` if nothing is critical, `1` if any check is `CRITICAL` or `ERROR`, so it can be used in scripts.

## Design notes

- **Read-only by design.** A diagnostic tool should never be the thing that breaks the machine.
- **The core never imports a UI.** Every check returns a plain `CheckResult`. The CLI, reports, and desktop interface all consume the same data.
- **OS-specific code is isolated** in `platforms/`, so the rest of the app doesn't care whether it runs on Windows or Linux.
- **Parsing is separated from running commands**, so the logic can be unit-tested with sample output instead of a real network or a real event log. Parsing relies on numeric fields, XML structure and return codes, not on translated text, so it is not tied to the system language.
- **Judgement is separated from data collection.** Thresholds and status rules are pure functions tested with fake values.
- **Tests don't depend on your machine or network.** Network, service and event-log checks are tested with mocked sockets, gateways and event data.
- **Automated pipeline.** GitHub Actions runs the tests on Windows and Linux for every push, and builds and publishes the executable when a version tag is pushed.

## Project structure

```text
neqstron/
├── .github/workflows/  # CI (tests on Windows and Linux) and release (builds the .exe)
├── src/neqstron/
│   ├── core/           # CheckResult model, subprocess helper
│   ├── diagnostics/    # system info, health, services, event log
│   ├── networking/     # layered network checks
│   ├── platforms/      # OS-specific code: gateway, ping, services, event log
│   ├── reporting/      # text, HTML and CSV reports
│   ├── api.py          # loopback-only JSON API for runs and history
│   ├── desktop.py      # native webview launcher for the built interface
│   ├── runner.py       # check groups shared by the interfaces
│   └── cli.py          # command-line entry point
├── frontend/           # Vue, TypeScript, Vite and Tailwind desktop UI
├── tools/              # PyInstaller entry points
│   └── webview_spike.py # optional Windows pywebview smoke test
├── tests/
├── docs/
└── screenshots/
```

## Platform support

| Platform | Status |
| -------- | ------ |
| Windows 10/11 | Primary target: developed and tested here, released as a standalone `.exe` |
| Linux | System, network and health checks and all report formats are unit-tested in CI on Ubuntu; services and event-log checks are Windows-only |
| macOS | Not supported yet |

## Roadmap

- [x] Core data model (`CheckResult`, `Status`)
- [x] System information
- [x] Network diagnostics (interfaces, gateway, internet, DNS)
- [x] Command-line interface with JSON output
- [x] System health checks: disk space, RAM and CPU pressure, top resource-heavy processes
- [x] Service and event-log inspection (Windows)
- [x] Report generation (text, HTML, CSV)
- [x] Continuous integration (tests on Windows and Linux)
- [x] Windows executable release (v0.1.0)
- [x] Diagnostic history and trends (local SQLite)
- [x] Desktop interface with charts and a light/dark theme

## Development

```bash
pip install -r requirements.txt
pip install -e .
pytest -v
```

For frontend development, start the API and Vite in separate terminals. The Vite proxy forwards API requests to the loopback server:

```bash
# Terminal 1, repository root
python -m neqstron --api

# Terminal 2
cd frontend
npm ci
npm run dev
```

Run the frontend checks and production build from `frontend/`:

```bash
npm test
npm run build
```

To build the executable locally:

```bash
cd frontend
npm ci
npm run build
cd ..
pip install -r requirements-build.txt
pip install -e ".[desktop]"
pyinstaller --onefile --name neqstron --paths src --copy-metadata neqstron --collect-all webview --add-data "frontend/dist;frontend/dist" tools/launcher.py
```

To try the Windows pywebview spike:

```bash
pip install -e ".[desktop]"
python tools/webview_spike.py
```

The window displays the local API health response. To test freezing the spike, run:

```bash
pyinstaller --onefile --name neqstron-webview-spike --paths src --collect-all webview tools/webview_spike.py
```

## License

Released under the [MIT License](LICENSE).

## Author

Serge Manju ([@CarmineAkanabe](https://github.com/CarmineAkanabe))
