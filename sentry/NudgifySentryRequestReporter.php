<?php

/**
 * This extension reports details about the (PSR-7) HTTP Request.
 */
class NudgifySentryRequestReporter implements NudgifySentryClientExtension
{
    public function apply($event, $exception, $request)
    {
        $httpHost = isset($_SERVER['HTTP_HOST']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])) : '';
        $event->addTag('site', $httpHost);

        $requestScheme = isset($_SERVER['REQUEST_SCHEME']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_SCHEME'])) : 'http';
        $requestUri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '/';

        $url = implode('', [
            "{$requestScheme}://",
            $httpHost,
            $requestUri,
        ]);

        $requestMethod = isset($_SERVER['REQUEST_METHOD']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD'])) : 'GET';
        $event->request = new NudgifySentryRequest($url, $requestMethod);

        $event->request->query_string = isset($_SERVER['QUERY_STRING']) ? sanitize_text_field(wp_unslash($_SERVER['QUERY_STRING'])) : '';

        $event->request->cookies = $_COOKIE;

        $headers = [];

        foreach ($_SERVER as $name => $value) {
            $headers[sanitize_text_field($name)] = sanitize_text_field($value);
        }

        $event->request->headers = $headers;
    }
}
