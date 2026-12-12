# The packaging's key folder

`bin/package-zip.sh <deploy-key-path>` copies the read-only deploy key here as `deploy_key` for the one `go build` of
`autoservice.exe`, and removes it when it ends. `.gitignore` keeps `deploy_key` out of the repository; nothing else
belongs in this folder (AS-025, B-LAUNCH-8).
