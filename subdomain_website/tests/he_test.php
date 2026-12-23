<?php
require '..\includes\heDNSClient.php';

$he = new HeDnsClient('username', 'password');
// Get the zone ID for your domain
$zoneId = $he->getZoneIdByDomain('domain.com');

// Add an A record: test.domain.com → 203.0.113.10
$status = $he->addRecord($zoneId, 'A', 'test4.domain.com', '203.0.113.10', 300);
echo "Add A: $status\n";
$zoneId = $he->getZoneIdByDomain('domain.com');
$all    = $he->listRecords($zoneId);
echo "All records:\n";
print_r($all);

// Add a CNAME record: alias.domain.com → realhost.example.net
//$status = $he->addRecord($zoneId, 'CNAME', 'alias.domain.com', 'realhost.example.net.', 300);
//echo "Add CNAME: $status\n";

// delete every record for test.domain.com (any type)
$deleted = $he->delRecords('domain.com', 'test4.domain.com');
foreach ($deleted as $d) {
    echo "Deleted {$d['type']} {$d['fqdn']} ({$d['id']}): {$d['status']}\n";
}
// if you already know the record id:
//$he->delRecord('domain.com', '123456789');


$zoneId = $he->getZoneIdByDomain('domain.com');
$all    = $he->listRecords($zoneId);
$txt    = $he->findRecordsByType($zoneId, 'TXT');
echo "All records:\n";
print_r($all);
