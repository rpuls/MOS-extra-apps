// Entrypoint: maps MOS's mail-relay values onto Mattermost's settings, then replaces itself with the server.
// The image has no shell to do this in a script.
package main

import (
	"os"
	"strings"
	"syscall"
)

var connectionSecurity = map[string]string{"tls": "TLS", "starttls": "STARTTLS"}

func main() {
	os.Setenv("MM_EMAILSETTINGS_CONNECTIONSECURITY", connectionSecurity[os.Getenv("MOS_SMTP_SECURITY")])
	os.Setenv("MM_EMAILSETTINGS_ENABLESMTPAUTH", boolString(os.Getenv("MM_EMAILSETTINGS_SMTPUSERNAME") != ""))
	if strings.TrimSpace(os.Getenv("MM_EMAILSETTINGS_SMTPSERVER")) == "" {
		os.Setenv("MM_EMAILSETTINGS_SENDEMAILNOTIFICATIONS", "false")
	}
	server := "/mattermost/bin/mattermost"
	if err := syscall.Exec(server, append([]string{server}, os.Args[1:]...), os.Environ()); err != nil {
		os.Stderr.WriteString("mos-start: " + err.Error() + "\n")
		os.Exit(1)
	}
}

func boolString(value bool) string {
	if value {
		return "true"
	}
	return "false"
}
