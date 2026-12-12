package main

// Every line the person reads (B-LAUNCH-12): English (D-AS-54 — Windows' console has no Armenian letters), plain and
// short, saying what happens and what to do. The app itself stays HY / EN.
const (
	txtTitle          = "Autoservice - launcher %s"
	txtAlreadyRunning = "The launcher is already open in another window. Please use that one."
	txtOS             = "System: %s"
	txtOSBad          = "Autoservice cannot run on this computer: it needs Windows 10 (22H2) or Windows 11, 64-bit. (%v)"
	txtPressEnter     = "Press Enter to close this window."

	txtWSLMissing   = "WSL 2 (the Linux layer Docker runs on) is not installed."
	txtWSLAsk       = "Install it now? Windows will ask for administrator permission. [y/n]"
	txtWSLInstall   = "Installing WSL 2..."
	txtDockerAsk    = "Download (about 600 MB) and install Docker Desktop? Windows will ask for administrator permission. [y/n]"
	txtDockerMiss   = "Docker Desktop is not installed. Autoservice runs inside it."
	txtDownloading  = "Downloading Docker Desktop from Docker's website..."
	txtProgress     = "  %d%% (%d / %d MB)"
	txtResuming     = "  Continuing the earlier download from %d%% (%d / %d MB)..."
	txtRetryAt      = "Connection lost at %d%%. Retrying in %d s (%d of %d)..."
	txtRetry        = "Connection lost. Retrying in %d s (%d of %d)..."
	txtDownloadFail = "Could not download Docker Desktop. Check the internet connection and run autoservice.exe again - it continues where it stopped. Or install Docker Desktop yourself from https://www.docker.com/products/docker-desktop/ and run autoservice.exe again."
	txtDownloadNo   = "Could not download Docker Desktop. (%v) Install Docker Desktop yourself from https://www.docker.com/products/docker-desktop/ and run autoservice.exe again."
	txtRedownload   = "The downloaded file did not pass the check, so I am downloading it again from the start. (%v)"
	txtVerifying    = "Checking the downloaded file's signature (Docker Inc)..."
	txtBadInstaller = "The downloaded file is not Docker's or is damaged, so I will not run it. (%v)"
	txtInstalling   = "Installing Docker Desktop (a few minutes)..."
	txtDeclined     = "I cannot install without administrator permission. Open autoservice.exe again when you are ready."
	txtNotInstalled = "Autoservice cannot run without it. Open autoservice.exe again when you are ready."
	txtInstallFail  = "The installation failed. (%v)"
	txtRestart      = "Done. Restart the computer, then open autoservice.exe again - I will continue from here."

	txtDockerStart   = "Starting Docker Desktop (up to 4 minutes)..."
	txtDockerNoStart = "Docker did not start. Open Docker Desktop yourself (accept its terms if it asks), wait until it says 'Engine running', then open autoservice.exe again."
	txtDockerReady   = "Docker is running."

	txtEnvLost           = "The file autoservice.env was deleted, but the database is still here: a new password would not open it. Put the file back next to this .exe (for example from the Recycle Bin or a backup) and open it again."
	txtOpenNetwork       = "Warning: Autoservice is open to other computers on the network (APP_BIND). Make sure the administrator's password has been changed."
	txtUpdateInterrupted = "The last update was interrupted (the window was closed), so I am going back to version %s."
	txtEnvWritten        = "I created the settings file (autoservice.env) with a new password. Do not delete it."
	txtFirstBuild        = "This is the first start, so I am building the program. It can take 10-20 minutes - do not close this window."
	txtStarting          = "Starting Autoservice..."
	txtWaiting           = "Waiting for the program to be ready..."
	txtMigrating         = "Updating the database structure..."
	txtSeeding           = "Loading the starting data (the login account, the warehouse places, the libraries)..."
	txtStartFail         = "Autoservice did not start. (%v)"
	txtStartHint         = "Choose 'Log' to see the details, or 'Open' to try again."
	txtOpened            = "Autoservice is open: %s"
	txtRunning           = "Autoservice is running: version %s"
	txtNoVersion         = "I do not know this version's number (version.txt is missing). The first 'Update' will set it."
	txtStateBroken       = "The launcher's state file (launcher-state.json) is damaged. (%v)"

	txtMenu = `
  1  Open     - open Autoservice in the browser
  2  Update   - get the new version
  3  Stop     - stop Autoservice
  4  Log      - the last 200 lines of the program's log
  5  Exit     - close this window (Autoservice keeps running)`
	txtChoose = "Type a number and press Enter:"
	txtWrong  = "There is no such choice. Type a number from 1 to 5."

	txtUpdateOff     = "Updates are not turned on in this .exe (no key was put in). Contact your Autoservice supplier."
	txtUpdateFetch   = "Checking GitHub for a new version..."
	txtUpToDate      = "You already have the latest version: %s."
	txtUpdating      = "Updating %s -> %s. Autoservice keeps running until the new version is ready..."
	txtUpdated       = "Updated to %s. Refresh the page in the browser."
	txtUpdateFail    = "The update failed: %s"
	txtStopped       = "Autoservice is stopped. 'Open' will start it again."
	txtStopFail      = "Could not stop it. (%v)"
	txtBye           = "Closing this window. Autoservice keeps running: %s"
	txtLogsFail      = "Could not read the log. (%v)"
	txtNewVersion    = "A new version is available: %s. Choose 'Update'."
	txtNewNotes      = "What is new: %s"
	txtTrennityOff   = "The trennity connection is not set up (launcher.json), so I am working without it."
	txtTrennityDown  = "Could not connect to trennity, so I am working without it. (%v)"
	txtOpenBrowserNo = "The browser did not open. Open this address yourself: %s"
)
