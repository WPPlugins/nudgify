<?php

/**
 * This class implements capture of {@see Event} instances directly to the
 * Sentry back-end via an HTTP request.
 */
class NudgifySentryDirectEventCapture implements NudgifySentryEventCapture
{
    /**
     * @var string|null
     */
    private $proxy;

    /**
     * @var NudgifySentryDSN
     */
    private $dsn;

    /**
     * @param  NudgifySentryDSN  $dsn
     * @param  string|null  $proxy  optional proxy server for outgoing HTTP requests (e.g. "tcp://proxy.example.com:5100")
     */
    public function __construct($dsn, $proxy = null)
    {
        $this->dsn = $dsn;
        $this->proxy = $proxy;
    }

    public function captureEvent($event)
    {
        $body = json_encode($event, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            NudgifySentryDSN::AUTH_HEADER_NAME.': '.$this->dsn->getAuthHeader(),
        ];

        try {
            $response = $this->fetch('POST', $this->dsn->getURL(), $body, $headers);
        } catch (RuntimeException $error) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log("SentryClient: unable to access Sentry service [{$error->getMessage()}]");
            }

            return; // NOTE: fail silently
        }

        $data = json_decode($response, true);

        $event->event_id = $data['id'];
    }

    /**
     * Perform an HTTP request and return the response body.
     *
     * The request must return a 200 status-code.
     *
     * @param  string  $method  HTTP method ("GET", "POST", etc.)
     * @param  string  $url
     * @param  string  $body
     * @param  array  $headers
     * @return string response body
     *
     * @throws RuntimeException if unable to open the resource
     * @throws RuntimeException for unexpected (non-200) response code
     */
    protected function fetch($method, $url, $body, $headers = [])
    {
        // Use WordPress HTTP API instead of fopen/fclose
        $args = [
            'method' => $method,
            'body' => $body,
            'headers' => [],
            'timeout' => 30,
        ];

        // Convert headers array to associative array
        foreach ($headers as $header) {
            if (strpos($header, ':') !== false) {
                list($key, $value) = explode(':', $header, 2);
                $args['headers'][trim($key)] = trim($value);
            }
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            throw new RuntimeException(
                sprintf(
                    'unable to open resource: %1$s %2$s',
                    esc_html($method),
                    esc_html($url)
                )
            );
        }

        $status = wp_remote_retrieve_response_code($response);

        if ($status !== 200) {
            $status_message = wp_remote_retrieve_response_message($response);
            throw new RuntimeException(
                sprintf(
                    'unexpected response status: %1$s %2$s (%3$s %4$s)',
                    esc_html($status),
                    esc_html($status_message),
                    esc_html($method),
                    esc_html($url)
                )
            );
        }

        return wp_remote_retrieve_body($response);
    }
}
