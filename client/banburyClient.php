<?php
ini_set("soap.wsdl_cache_enabled","0");

$wsdl = "http://localhost/RAKBooks/suppliers/banbury/service.wsdl";

try {
    $client = new SoapClient($wsdl);

    $resp = $client->SearchAllBook([
        "srchkey" => "",
        "cuisine" => "",
        "author"  => ""
    ]);

    $xml = simplexml_load_string($resp);

    echo "<h2>Books</h2>";
    echo "<ul>";

    if ($xml && isset($xml->book)) {
        foreach ($xml->book as $b) {
            echo "<li>{$b->title} — {$b->author} — {$b->price}</li>";
        }
    } else {
        echo "<li>No books found</li>";
    }
    echo "</ul>";

} catch(Exception $e) {
    echo "SOAP Error: " . $e->getMessage();
}
?>
