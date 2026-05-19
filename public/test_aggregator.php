<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/aggregator.php';

echo "<h2>Testing Aggregator Function</h2>";

echo "<h3>Calling searchAllSuppliers()...</h3>";

$books = searchAllSuppliers('', '', '', null, null);

echo "<strong>Books returned:</strong> " . count($books) . "<br><br>";

if (count($books) > 0) {
    echo "<pre>";
    print_r($books);
    echo "</pre>";
} else {
    echo "❌ No books returned!<br>";
    
    // Test inline
    echo "<h3>Testing inline SOAP call:</h3>";
    
    $wsdl = 'http://localhost/RAKBooks/suppliers/banbury/service.wsdl';
    
    try {
        $client = new SoapClient($wsdl, ['cache_wsdl' => WSDL_CACHE_NONE]);
        $result = $client->SearchAllBook('', '', '', null, null);
        
        echo "Result type: " . gettype($result) . "<br>";
        echo "Result length: " . strlen($result) . "<br>";
        echo "Result preview:<br><textarea style='width:100%;height:150px;'>$result</textarea><br>";
        
        $xml = simplexml_load_string($result);
        
        if ($xml && isset($xml->book)) {
            echo "✅ XML parsed, has 'book' element<br>";
            echo "Number of books: " . count($xml->book) . "<br>";
            
            foreach ($xml->book as $book) {
                echo "- Title: " . (string)$book->title . ", Price: " . (float)$book->price . "<br>";
            }
        } else {
            echo "❌ XML parsed but no 'book' element<br>";
            echo "<pre>";
            print_r($xml);
            echo "</pre>";
        }
        
    } catch (Exception $e) {
        echo "❌ Error: " . $e->getMessage() . "<br>";
    }
}
?>