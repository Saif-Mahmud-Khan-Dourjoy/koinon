#!/bin/bash

BASE_URL="https://"
COMMON_PATH="/gitlab.php"
WEBHOOK_SECRET_TOKEN=Koinon-Gitlab-Callback-Secret

if [ -z "$WEBHOOK_SECRET_TOKEN" ]; then
	echo "Error: WEBHOOK_SECRET_TOKEN is not set"
	exit 1
fi

if [ -z "$DOMAINS" ]; then
	echo "Error: DOMAINS is not set"
	exit 1
fi

# If only one domain is passed, don't treat it as a list
domains_array=("$DOMAINS")

trigger_webhook() {
	local webhook="$1"
	local response_file=$(mktemp)
	local http_code=$(curl -s -w "%{http_code}" -X POST \
		-H "Content-Type: application/json" \
		-H "X-Gitlab-Token: $WEBHOOK_SECRET_TOKEN" \
		-o "$response_file" \
		"$webhook")

	echo "Webhook: $webhook"
	echo "HTTP status code: $http_code"
	echo "Response body:"

	if [ "$http_code" = "200" ]; then
		echo "Successfully triggered webhook"
		    jq -r '
      "Status: " + .status,
      "Message:",
      (.message | split("\n") | map("  " + .) | join("\n"))
    ' "$response_file"
	else
		echo "Error triggering webhook"
		cat "$response_file"
		rm "$response_file"
		return 1
	fi
	echo "----------------------"
	rm "$response_file"
}

for domain in "${domains_array[@]}"; do
	webhook="${BASE_URL}${domain}${COMMON_PATH}"
	if ! trigger_webhook "$webhook"; then
		echo "Failed to trigger webhook: $webhook"
		exit 1
	fi
done
