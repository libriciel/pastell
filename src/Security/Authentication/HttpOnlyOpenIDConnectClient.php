<?php

declare(strict_types=1);

namespace Pastell\Security\Authentication;

use Jumbojett\OpenIDConnectClient;
use Pastell\Validator\UrlValidator;

class HttpOnlyOpenIDConnectClient extends OpenIDConnectClient
{
    protected function fetchURL($url, $post_body = null, $headers = [])
    {
        $url = (string)$url;
        // Without scheme, curl guesses the protocol from the host name (dict., ftp...)
        if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
            $url = 'http://' . $url;
        }
        (new UrlValidator())->validate($url);
        return parent::fetchURL($url, $post_body, $headers);
    }
}
