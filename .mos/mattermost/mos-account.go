// MOS account command for Mattermost: reads {username, email, password} as one JSON line on stdin and makes that
// user a system admin through the server's local-mode socket, which only processes inside the container can reach.
// The image has no shell, and mmctl takes passwords only as arguments, hence this small program.
package main

import (
	"bufio"
	"bytes"
	"context"
	"encoding/json"
	"fmt"
	"io"
	"net"
	"net/http"
	"os"
	"regexp"
	"time"
)

const socket = "/var/tmp/mattermost_local.socket"

var validUsername = regexp.MustCompile(`^[a-z][a-z0-9._-]{2,21}$`)

type request struct {
	Username string `json:"username"`
	Email    string `json:"email"`
	Password string `json:"password"`
}

func answer(key, value string) {
	out, _ := json.Marshal(map[string]string{key: value})
	fmt.Println(string(out))
	os.Exit(0)
}

var client = &http.Client{
	Timeout: 30 * time.Second,
	Transport: &http.Transport{
		DialContext: func(ctx context.Context, _, _ string) (net.Conn, error) {
			return (&net.Dialer{}).DialContext(ctx, "unix", socket)
		},
	},
}

func call(method, path string, body any) (int, map[string]any, error) {
	var payload io.Reader
	if body != nil {
		encoded, err := json.Marshal(body)
		if err != nil {
			return 0, nil, err
		}
		payload = bytes.NewReader(encoded)
	}
	req, err := http.NewRequest(method, "http://localhost/api/v4"+path, payload)
	if err != nil {
		return 0, nil, err
	}
	req.Header.Set("Content-Type", "application/json")
	resp, err := client.Do(req)
	if err != nil {
		return 0, nil, err
	}
	defer resp.Body.Close()
	parsed := map[string]any{}
	_ = json.NewDecoder(resp.Body).Decode(&parsed)
	return resp.StatusCode, parsed, nil
}

func must(status int, body map[string]any, err error) {
	if err != nil || status >= 300 {
		fmt.Fprintf(os.Stderr, "mos-account: status %d %v %v\n", status, body["id"], err)
		answer("error", "failed")
	}
}

func main() {
	line, err := bufio.NewReader(os.Stdin).ReadBytes('\n')
	if err != nil && len(line) == 0 {
		answer("error", "failed")
	}
	var in request
	if json.Unmarshal(line, &in) != nil {
		answer("error", "failed")
	}
	if !validUsername.MatchString(in.Username) {
		answer("error", "username-rejected")
	}
	if len(in.Password) < 8 || len(in.Password) > 72 {
		answer("error", "password-rejected")
	}
	if status, _, err := call("GET", "/system/ping", nil); err != nil || status != 200 {
		answer("error", "not-ready")
	}

	result := "updated"
	status, user, err := call("GET", "/users/username/"+in.Username, nil)
	if err != nil {
		answer("error", "not-ready")
	}
	if status == 404 {
		created, body, err := call("POST", "/users", in)
		if err != nil {
			answer("error", "failed")
		}
		if created == 400 {
			if id, _ := body["id"].(string); regexp.MustCompile(`password`).MatchString(id) {
				answer("error", "password-rejected")
			}
			answer("error", "failed")
		}
		must(created, body, nil)
		user, result = body, "created"
	} else if status != 200 {
		answer("error", "failed")
	} else {
		must(call("PUT", "/users/"+user["id"].(string)+"/password", map[string]string{"new_password": in.Password}))
	}

	id, _ := user["id"].(string)
	must(call("PUT", "/users/"+id+"/roles", map[string]string{"roles": "system_admin system_user"}))
	answer("result", result)
}
