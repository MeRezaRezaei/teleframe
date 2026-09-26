# Subagent report `ses_fd51f0630ffeAqOQa6tc2DWnwI`

- agent: `general`
- model: `{"id":"antigravity/gemini-pro-agent","providerID":"opencode-omniroute","variant":"high"}`
- parent session: `ses_fdb15ac69ffenYQMdHcAm45F4W`
- title: Dissect SSH vs Sudo X11 Chrome Launching (@general subagent)
- started: 2026-08-22T19:09:42Z
- messages: 12
- tokens in/out/reasoning: 191047/1706/9896

---

The mystery of the hanging terminal when spawning GUI applications through `sudo` comes down to two deep interactions in Linux: **Pseudo-TTY File Descriptors (FDs)** and **PAM (Pluggable Authentication Modules) logind hooks**. 

Here is exactly why your previous approaches failed, why SSH succeeded, and how to flawlessly replicate the SSH behavior using native Bash.

### 1. Why `sudo` Hung & `ssh -f` Worked
When you run `ssh -f user@localhost chrome`, the SSH daemon works its magic in two layers that standard `sudo` actively skips:

**A. Pseudo-TTY Shedding & FD Isolation:**
When you run `sudo -u user chrome &`, the command is backgrounded in your shell, **but it inherits file descriptors 0, 1, and 2** (stdin, stdout, stderr) mapping back to the root terminal's PTY. Chrome spawns dozens of background processes (GPU threads, Crashpad, extensions). Even if Chrome itself backgrounds, those child processes keep tracking `stdout/stderr`. Your terminal emulator waits for an EOF (end-of-file) signal on those pipes. Since the child threads never close them, the terminal hangs indefinitely. 

In contrast, `ssh -f` does **not** request a PTY (like `-t` does). It explicitly maps standard input/output/error streams to `/dev/null`, and the SSH daemon invokes a C function called `setsid()` to place the executed process into an entirely new session group, completely untethering it from your SSH client's terminal. 

**B. PAM Hooks and DBus Access (`systemd-run` failure):**
Why did `systemd-run --user` fail? Because `sudo` uses the `/etc/pam.d/sudo` configuration, which defaults to `common-session-noninteractive`. This explicitly **does not load** `pam_systemd.so`. Without `pam_systemd.so`, `logind` does not recognize the `sudo` execution as a proper user session: it fails to inject `XDG_RUNTIME_DIR` and `DBUS_SESSION_BUS_ADDRESS`.

When you use SSH, `/etc/pam.d/sshd` loads `common-session` (which includes `pam_systemd.so`). SSH perfectly mounts you into the user's graphical DBus session seamlessly.

### 2. The Solution: Replicating SSH in Native Bash

To achieve the "smooth like a click" launch without hanging automate scripts, we can combine `setsid`, full FD redirection, and manual environment injection to mimic exactly what SSH's backend does. 

Here is your definitive runner script.

### `stealth-launcher.sh`

```bash
#!/usr/bin/env bash
# stealth-launcher.sh
# Seamlessly detaches a GUI app from a terminal without hanging, emulating 'ssh -f'

TARGET_USER="merezarezaei"
COMMAND="google-chrome --no-sandbox"

# 1. Retrieve the UID to map systemd sockets properly
TARGET_UID=$(id -u "$TARGET_USER")

# 2. Execute via sudo as the target user.
# Using bash -c allows us to tightly control the execution environment.
sudo -u "$TARGET_USER" bash -c "
    # A. REBUILD SYSTEMD ENVIRONMENT:
    # Emulate what pam_systemd.so provides via SSH so X11 and DBus work perfectly.
    export DISPLAY=:10.0
    export XDG_RUNTIME_DIR=/run/user/${TARGET_UID}
    export DBUS_SESSION_BUS_ADDRESS=unix:path=/run/user/${TARGET_UID}/bus

    # B. SSH-STYLE PTY SHEDDING:
    # 1. setsid: Creates a new session/process group, completely shedding the PTY.
    # 2. </dev/null >/dev/null 2>&1: Closes all physical TTY file descriptors so the 
    #    parent terminal receives its EOF immediately.
    # 3. & (background): Double-forks, yielding the terminal back instantly.

    setsid ${COMMAND} </dev/null >/dev/null 2>&1 &
"
```

Save this script and run it. Because both DBus bindings and TTY pipe closures are natively handled, your automation runners won't hang, Chrome will cleanly adopt to `systemd`/`init` in the background, and all profiles will be controllable invisibly on Display `:10.0`.
