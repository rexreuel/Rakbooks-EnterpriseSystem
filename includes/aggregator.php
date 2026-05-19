<?php
/**
 * Aggregator.php - Searches across all 3 supplier SOAP services
 * Returns merged results from Banbury, Cerebro, and Plutonium
 */

function searchBooksAcrossSuppliers($srchkey, $category, $author, $minPrice = null, $maxPrice = null)
{
    $suppliers = ['banbury', 'cerebro', 'plutonium'];
    $allBooks = [];

    foreach ($suppliers as $supplier) {
        try {
            $wsdl = "http://localhost/RAKBooks/suppliers/" . $supplier . "/service.wsdl";

            $client = new SoapClient($wsdl, [
                'cache_wsdl' => WSDL_CACHE_NONE,
                'connection_timeout' => 5,
                'exceptions' => true
            ]);

            // Call SearchAllBook SOAP function
            $result = $client->SearchAllBook(
                $srchkey,
                $category,
                $author,
                $minPrice,
                $maxPrice
            );

            // Parse XML result
            $xml = simplexml_load_string($result);

            if ($xml && $xml->book) {
                foreach ($xml->book as $book) {
                    $bookData = [
                        'book_id' => (int) $book->book_id,
                        'title' => (string) $book->title,
                        'author' => (string) $book->author,
                        'price' => (float) $book->price,
                        'stock' => (int) ($book->stock ?? 0),
                        'category' => (string) $book->category,
                        'supplier' => (string) $book->supplier,
                        'image_url' => (string) ($book->image_url ?? 'https://via.placeholder.com/200x300?text=No+Image'),
                        'avg_rating' => (float) ($book->avg_rating ?? 0),
                        'rating_count' => (int) ($book->rating_count ?? 0)
                    ];

                    $allBooks[] = $bookData;
                }
            }

        } catch (SoapFault $e) {
            error_log("SOAP Fault from $supplier: " . $e->getMessage());
            // Continue with other suppliers if one fails
            continue;
        } catch (Exception $e) {
            error_log("Exception from $supplier: " . $e->getMessage());
            // Continue with other suppliers if one fails
            continue;
        }
    }

    // Sort by price (ascending)
    usort($allBooks, function ($a, $b) {
        return $a['price'] <=> $b['price'];
    });

    return $allBooks;
}

/**
 * Get details for a specific book
 */
function getBookDetailsFromSupplier($bookId, $supplier)
{
    try {
        $wsdl = "http://localhost/RAKBooks/suppliers/" . strtolower($supplier) . "/service.wsdl";

        $client = new SoapClient($wsdl, [
            'cache_wsdl' => WSDL_CACHE_NONE,
            'connection_timeout' => 5,
            'exceptions' => true
        ]);

        $result = $client->getBookDetails($bookId);

        $xml = simplexml_load_string($result);

        if ($xml->status == 'success') {
            return [
                'status' => 'success',
                'book' => [
                    'book_id' => (int) $xml->book_id,
                    'title' => (string) $xml->title,
                    'author' => (string) $xml->author,
                    'price' => (float) $xml->price,
                    'stock' => (int) ($xml->stock ?? 0),
                    'category' => (string) $xml->category,
                    'supplier' => (string) $xml->supplier,
                    'image_url' => (string) ($xml->image_url ?? 'https://via.placeholder.com/200x300?text=No+Image')
                ]
            ];
        } else {
            return [
                'status' => 'failure',
                'message' => (string) $xml->message
            ];
        }

    } catch (Exception $e) {
        error_log("Error getting book details from $supplier: " . $e->getMessage());
        return [
            'status' => 'failure',
            'message' => 'Service temporarily unavailable'
        ];
    }
}

?>