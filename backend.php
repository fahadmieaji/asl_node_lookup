<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

set_time_limit(30);

$callsignQuery = isset($_GET['callsign']) ? strtoupper(trim($_GET['callsign'])) : '';

if (empty($callsignQuery)) {
    echo json_encode(['error' => 'No callsign provided']);
    exit;
}

// 1. Fetch Node Directory (allmondb)
$allmonUrl = 'https://allmondb.allstarlink.org/allmondb.php';
$allmonData = @file_get_contents($allmonUrl);

if ($allmonData === false) {
    echo json_encode(['error' => 'Failed to fetch node directory']);
    exit;
}

$nodes = [];
$lines = explode("\n", $allmonData);

// Initialize nodes from AllmonDB
foreach ($lines as $line) {
    if (empty(trim($line))) continue;
    $parts = explode('|', $line);
    if (count($parts) >= 2) {
        $nodeStr = trim($parts[0]);
        $call = strtoupper(trim($parts[1]));
        
        if ($call === $callsignQuery) {
            $nodes[$nodeStr] = [
                'node' => $nodeStr,
                'callsign' => $call,
                'description' => isset($parts[2]) ? trim($parts[2]) : '',
                'location' => isset($parts[3]) ? trim($parts[3]) : '',
                'ip' => 'Unknown',
                'port' => '',
                'status' => 'Offline',
                'frequency' => '',
                'tone' => '',
                'lat' => '',
                'lon' => '',
                'uptime' => '',
                'version' => '',
                'keyed' => false,
                'connected_nodes' => [],
                'last_seen' => ''
            ];
        }
    }
}

if (empty($nodes)) {
    echo json_encode([]);
    exit;
}

// 2. Fetch Registration Data (gennodes) - Reliable Source for IP/Status
$genNodesUrl = 'https://snodes.allstarlink.org/gennodes.php';
$genData = @file_get_contents($genNodesUrl);

if ($genData !== false) {
    $genLines = explode("\n", $genData);
    foreach ($genLines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '[') continue;
        
        // Format: 2000=radio@1.2.3.4:4569/2000,1.2.3.4
        $eqPos = strpos($line, '=');
        if ($eqPos === false) continue;
        
        $nodeId = substr($line, 0, $eqPos);
        
        // Only update if this node is in our search results
        if (isset($nodes[$nodeId])) {
            $nodes[$nodeId]['status'] = 'Registered'; // Found in registration list
            
            if (preg_match('/radio@([^:]+):(\d+)/', $line, $matches)) {
                $nodes[$nodeId]['ip'] = $matches[1];
                $nodes[$nodeId]['port'] = $matches[2];
            }
        }
    }
}

// 3. Fetch Detailed Stats (Live API)
$multiCurl = [];
$mh = curl_multi_init();

foreach ($nodes as $nodeId => $data) {
    $url = "https://stats.allstarlink.org/api/stats/" . $nodeId;
    $multiCurl[$nodeId] = curl_init();
    curl_setopt($multiCurl[$nodeId], CURLOPT_URL, $url);
    curl_setopt($multiCurl[$nodeId], CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($multiCurl[$nodeId], CURLOPT_TIMEOUT, 4);
    curl_setopt($multiCurl[$nodeId], CURLOPT_USERAGENT, 'AllStarLink-Node-Lookup/1.0');
    curl_multi_add_handle($mh, $multiCurl[$nodeId]);
}

$active = null;
do {
    $mrc = curl_multi_exec($mh, $active);
} while ($mrc == CURLM_CALL_MULTI_PERFORM);

while ($active && $mrc == CURLM_OK) {
    if (curl_multi_select($mh) != -1) {
        do {
            $mrc = curl_multi_exec($mh, $active);
        } while ($mrc == CURLM_CALL_MULTI_PERFORM);
    }
}

// Process API Results
foreach ($multiCurl as $nodeId => $ch) {
    $response = curl_multi_getcontent($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($httpCode == 200 && $response) {
        $json = json_decode($response, true);
        
        if (json_last_error() === JSON_ERROR_NONE && isset($json['stats'])) {
            $stats = $json['stats'];
            $data = $stats['data'] ?? [];
            $userNode = $json['user_node'] ?? [];
            $server = $userNode['server'] ?? [];
            
            // Stats API confirmed contact
            $nodes[$nodeId]['status'] = 'Online'; 
            
            // Prefer API IP if available, otherwise keep gennodes IP
            if (!empty($userNode['ipaddr'])) $nodes[$nodeId]['ip'] = $userNode['ipaddr'];
            if (!empty($userNode['port'])) $nodes[$nodeId]['port'] = $userNode['port'];
            
            if (!empty($userNode['node_frequency'])) $nodes[$nodeId]['frequency'] = $userNode['node_frequency'];
            if (!empty($userNode['node_tone'])) $nodes[$nodeId]['tone'] = $userNode['node_tone'];
            
            if (!empty($server['Latitude'])) $nodes[$nodeId]['lat'] = $server['Latitude'];
            if (!empty($server['Longitude'])) $nodes[$nodeId]['lon'] = $server['Longitude'];
            
            $nodes[$nodeId]['version'] = $data['apprptvers'] ?? '';
            $nodes[$nodeId]['keyed'] = $data['keyed'] ?? false;
            $nodes[$nodeId]['connected_nodes'] = $data['linkedNodes'] ?? [];
            $nodes[$nodeId]['last_seen'] = $json['updated_at'] ?? '';
            
            if (isset($data['apprptuptime'])) {
                $seconds = intval($data['apprptuptime']);
                $dtF = new DateTime('@0');
                $dtT = new DateTime("@$seconds");
                $nodes[$nodeId]['uptime'] = $dtF->diff($dtT)->format('%a days, %h hours, %i min');
            }
        }
    }
    
    curl_multi_remove_handle($mh, $ch);
    curl_close($ch);
}

curl_multi_close($mh);

echo json_encode(array_values($nodes));
?>
