<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "<h2>Testing SOAP Search</h2>";

$suppliers = [
    'Banbury' => 'http://localhost/RAKBooks/suppliers/banbury/service.wsdl',
    'Cerebro' => 'http://localhost/RAKBooks/suppliers/cerebro/service.wsdl',
    'Plutonium' => 'http://localhost/RAKBooks/suppliers/plutonium/service.wsdl'
];

foreach ($suppliers as $name => $wsdl) {
    echo "<h3>$name</h3>";
    try {
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
        $result = $client->SearchAllBook('', '', '', null, null);
        
        echo "Raw result:<br><textarea style='width:100%;height:100px;'>$result</textarea><br>";
        
        $xml = simplexml_load_string($result);
        if ($xml && $xml->book) {
            echo "✅ Found " . count($xml->book) . " books<br>";
        } else {
            echo "❌ No books in XML<br>";
        }
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "<br>";
    }
    echo "<hr>";
}
?>