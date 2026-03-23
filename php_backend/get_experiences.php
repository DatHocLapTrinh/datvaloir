<?php
require_once 'bootstrap.php';

// Location key mapping
$locMap = ['Hanoi' => 'hanoi', 'Da Nang' => 'danang', 'Ho Chi Minh City' => 'hcmc'];
$colorMap = ['hanoi' => 'from-red-900/80 to-black/80', 'danang' => 'from-blue-900/80 to-black/80', 'hcmc' => 'from-purple-900/80 to-black/80'];

try {
    $db = Database::getInstance()->getConnection();
    
    $query = "SELECT e.*, l.name as location_name 
              FROM experiences e
              JOIN locations l ON e.location_id = l.id";
    $stmt = $db->query($query);
    $experiences = $stmt->fetchAll();
    
    $result = array_map(function($e) use ($locMap, $colorMap) {
        $locKey = $locMap[$e['location_name']] ?? strtolower(str_replace(' ', '', $e['location_name']));
        $locLabel = $e['location_name'] . ($locKey === 'hanoi' ? ' Capital' : ($locKey === 'danang' ? ' Coast' : ''));
        
        // Decode itinerary - it may be features array or full itinerary objects
        $itineraryRaw = json_decode($e['itinerary'] ?? '[]', true);
        
        // Build rich itinerary from static data as the DB doesn't store full objects yet
        $itinerary = getItinerary($locKey);
        $inclusions = getInclusions($locKey);
        
        return [
            "id" => $locKey,
            "db_id" => $e['id'],
            "location" => $locLabel,
            "title" => $e['title'],
            "shortDesc" => getShortDesc($locKey),
            "longDesc" => getLongDesc($locKey),
            "price" => "$" . number_format($e['price'], 0),
            "image" => getExperienceImage($locKey),
            "gallery" => getExperienceGallery($locKey),
            "tags" => is_array($itineraryRaw) && isset($itineraryRaw[0]) && is_string($itineraryRaw[0]) ? $itineraryRaw : ["Luxury", "Private", "Exclusive"],
            "color" => $colorMap[$locKey] ?? 'from-gray-900/80 to-black/80',
            "details" => [
                "duration" => $e['duration_hours'] . " Hours",
                "groupSize" => "Private (Max " . $e['max_participants'] . ")",
                "startTime" => getStartTime($locKey),
                "inclusions" => $inclusions
            ],
            "itinerary" => $itinerary
        ];
    }, $experiences);

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}

// --- Rich Data Helpers ---

function getExperienceImage($loc) {
    if ($loc === 'hanoi') return "/images/exp_hn.jpg";
    if ($loc === 'danang') return "/images/exp_dn.jpg";
    return "/images/exp_sg.jpg";
}

function getExperienceGallery($loc) {
    if ($loc === 'hanoi') return ['/images/exp_hn.jpg', '/images/exp_hn_g1.jpg', '/images/exp_hn_g2.jpg'];
    if ($loc === 'danang') return ['/images/exp_dn.jpg', '/images/exp_dn_g1.jpg', '/images/exp_dn_g2.jpg'];
    return ['/images/exp_sg.jpg', '/images/exp_sg_g1.jpg', '/images/exp_sg_g2.jpg'];
}

function getShortDesc($loc) {
    if ($loc === 'hanoi') return "A private historian tour of the Temple of Literature followed by a vintage Vespa street-food adventure.";
    if ($loc === 'danang') return "Set sail on a private catamaran. Snorkel in coral reefs and enjoy a champagne sunset BBQ.";
    return "VIP helicopter tour followed by a mixology masterclass at our exclusive 68th-floor Sky Bar.";
}

function getLongDesc($loc) {
    if ($loc === 'hanoi') return "Peel back the layers of Hanoi's thousand-year history. This immersive journey goes beyond the guidebooks, connecting you with the living soul of the capital. From the scholarly silence of the Temple of Literature to the chaotic symphony of street food alleys, and finally, the refined elegance of royal cuisine.";
    if ($loc === 'danang') return "Escape the mainland and surrender to the rhythm of the ocean. This exclusive charter takes you to the pristine biosphere of the Cham Islands. Whether you seek the thrill of deep-sea fishing or the serenity of a sunset cocktail on the deck, the crew is dedicated to your absolute freedom.";
    return "See Saigon from a perspective reserved for the few. This high-octane experience captures the electric energy of Vietnam's economic powerhouse. From the roar of the helicopter blades to the clink of crystal glasses at the city's highest bar, this is urban luxury redefined.";
}

function getStartTime($loc) {
    if ($loc === 'hanoi') return "15:00 PM";
    if ($loc === 'danang') return "14:00 PM";
    return "17:30 PM";
}

function getInclusions($loc) {
    if ($loc === 'hanoi') return ["Private Historian Guide", "Vintage Vespa Chauffeurs", "Royal Cuisine Dinner", "Exclusive Temple Access"];
    if ($loc === 'danang') return ["Private Catamaran Charter", "Personal Chef", "Snorkeling Equipment", "Champagne Sunset BBQ"];
    return ["Private Helicopter Tour", "Limousine Transfer", "Mixology Class", "Reserved VIP Table"];
}

function getItinerary($loc) {
    if ($loc === 'hanoi') return [
        ["time" => "15:00", "activity" => "Temple of Literature", "desc" => "Exclusive after-hours access. A private historian walks you through the ancient university, detailing the scholarly heritage of Vietnam."],
        ["time" => "16:30", "activity" => "Vespa Street Exploration", "desc" => "Board a fleet of vintage Vespas driven by expert locals. Weave through the chaotic beauty of the Old Quarter at dusk."],
        ["time" => "18:00", "activity" => "Hidden Cafe Tasting", "desc" => "Stop at a century-old secret cafe for an authentic Egg Coffee tasting, overlooking Hoan Kiem Lake."],
        ["time" => "19:30", "activity" => "Royal Cuisine Dining", "desc" => "Conclude with an opulent 8-course dinner at a restored French colonial villa, strictly featuring recipes once served to emperors."]
    ];
    if ($loc === 'danang') return [
        ["time" => "14:00", "activity" => "Pier Embarkation", "desc" => "Transfer from Ocean Villas to the private pier. Board your exclusive 60-foot luxury catamaran."],
        ["time" => "15:00", "activity" => "Cham Islands Snorkeling", "desc" => "Anchor at the pristine biosphere reserve. Explore vibrant coral reefs with top-tier snorkeling gear and your dive master."],
        ["time" => "17:00", "activity" => "Sunset Cruise", "desc" => "Sail along the dramatic coastline of the Son Tra Peninsula as the sun begins to set over the East Sea."],
        ["time" => "18:30", "activity" => "Champagne Ocean BBQ", "desc" => "Your personal chef prepares a bespoke seafood barbecue on deck, perfectly paired with vintage champagne."]
    ];
    return [
        ["time" => "17:30", "activity" => "Limousine Transfer", "desc" => "Pickup from the hotel lobby in a Mercedes-Maybach S650 to the private helipad."],
        ["time" => "18:00", "activity" => "Sunset Helicopter Tour", "desc" => "A 20-minute flight over the meandering Saigon River and the glittering skyscrapers of District 1 as the city lights up."],
        ["time" => "19:00", "activity" => "Arrival at Sky Bar 68", "desc" => "Land and be escorted via private elevator to the Penthouse Sky Bar. Your reserved table offers the best view in the house."],
        ["time" => "19:30", "activity" => "Mixology Masterclass", "desc" => "Our Head Mixologist guides you in crafting your own signature cocktail using rare Vietnamese herbs and premium spirits."]
    ];
}
?>
