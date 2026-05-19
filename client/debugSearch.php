<?php
// RAKBooks/client/debugSearch.php
ini_set("soap.wsdl_cache_enabled", "0");
$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl, ['trace' => 1, 'exceptions' => 1]);

    // CHANGE the keyword below to test different filters
    $params = ['srchkey' => 'soap', 'cuisine' => '', 'author' => ''];

    // Call SOAP
    $resp = $client->SearchAllBook($params);

    // Show raw response from SoapClient (what the server returned)
    echo "<h3>Raw SOAP response (string)</h3><pre>";
    echo htmlspecialchars($resp);
    echo "</pre>";

    // Also try to parse and pretty-print the XML
    echo "<h3>Parsed XML</h3><pre>";
    $xml = @simplexml_load_string($resp);
    if ($xml === false) {
        echo "Failed to parse XML. Response above may be empty or invalid.\n";
    } else {
        print_r($xml);
    }
    echo "</pre>";

    // For extra debugging, show the full last response headers (optional)
    echo "<h3>HTTP/Soap Debug</h3><pre>";
    echo "Last Request:\n" . htmlspecialchars($client->__getLastRequest()) . "\n\n";
    echo "Last Response:\n" . htmlspecialchars($client->__getLastResponse()) . "\n";
    echo "</pre>";

} catch (Exception $e) {
    echo "<h3>SOAP Error</h3><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
}
