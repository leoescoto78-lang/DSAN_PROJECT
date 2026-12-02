
<?php
session_start();

/* ==========================================================
   FORT WORTH AIRBNB ANALYTICS SYSTEM
   LISTINGS PAGE
   PHP 5.6 Compatible
   ========================================================== */


/* ==========================================================
   1. CHECK ADMINISTRATOR SESSION
   ========================================================== */

if (
    !isset($_SESSION["admin_logged_in"]) ||
    $_SESSION["admin_logged_in"] !== true
) {
    header("Location: ../login/login_interface.php");
    exit();
}


/* ==========================================================
   2. ADMINISTRATOR INFORMATION
   ========================================================== */

$adminName = "Admin";
$adminInitials = "AD";
$adminRole = "Administrator";

if (
    isset($_SESSION["admin_name"]) &&
    trim($_SESSION["admin_name"]) != ""
) {

    $adminName = trim($_SESSION["admin_name"]);

    $nameParts = preg_split('/\s+/', $adminName);

    $adminInitials = strtoupper(substr($nameParts[0], 0, 1));

    if (isset($nameParts[1])) {
        $adminInitials .= strtoupper(substr($nameParts[1], 0, 1));
    }

}


/* ==========================================================
   3. HELPER FUNCTIONS
   ========================================================== */

function clean_text($value) {

    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );

}


function get_value($listing, $column) {

    if (isset($listing[$column])) {
        return trim((string)$listing[$column]);
    }

    return "";

}


function get_display_value($listing, $column) {

    $value = get_value($listing, $column);

    if ($value == "") {
        return "—";
    }

    return clean_text($value);

}


function get_price($value) {

    $value = str_replace(
        array("$", ","),
        "",
        trim((string)$value)
    );

    if ($value == "" || !is_numeric($value)) {
        return null;
    }

    $price = (float)$value;

    if ($price <= 0) {
        return null;
    }

    return $price;

}


function get_query_value($key) {

    if (isset($_GET[$key]) && is_scalar($_GET[$key])) {
        return trim((string)$_GET[$key]);
    }

    return "";

}


/* ==========================================================
   4. READ LISTINGS CSV FILE
   ========================================================== */

$csv_file = dirname(__FILE__) . '/../data/listings.csv';

$listings = array();
$headers = array();
$csv_loaded = false;

if (
    is_readable($csv_file) &&
    ($file = fopen($csv_file, "r")) !== false
) {

    $headers = fgetcsv($file);

    if ($headers !== false && count($headers) > 0) {

        /* Remove UTF-8 BOM from first column */

        $headers[0] = preg_replace(
            '/^\xEF\xBB\xBF/',
            '',
            $headers[0]
        );


        /* Clean column names */

        for ($i = 0; $i < count($headers); $i++) {
            $headers[$i] = trim($headers[$i]);
        }


        /* Read listing records */

        while (($row = fgetcsv($file)) !== false) {

            if (count($row) == count($headers)) {

                $listing = array_combine($headers, $row);

                if ($listing !== false) {
                    $listings[] = $listing;
                }

            }

        }

        $csv_loaded = true;

    }

    fclose($file);

}


/* ==========================================================
   5. SEARCH AND FILTER VALUES
   ========================================================== */

$search = get_query_value("search");

$room_filter = get_query_value("room_type");

$property_filter = get_query_value("property_type");

$neighborhood_filter = get_query_value("neighborhood");


/* ==========================================================
   6. GET AVAILABLE FILTER OPTIONS
   ========================================================== */

$room_types = array();

$property_types = array();

$neighborhoods = array();


foreach ($listings as $listing) {

    $room = get_value($listing, "room_type");

    $property = get_value($listing, "property_type");

    $neighborhood = get_value(
        $listing,
        "neighbourhood_cleansed"
    );


    if ($room != "") {
        $room_types[$room] = $room;
    }


    if ($property != "") {
        $property_types[$property] = $property;
    }


    if ($neighborhood != "") {
        $neighborhoods[$neighborhood] = $neighborhood;
    }

}


$room_types = array_values($room_types);

$property_types = array_values($property_types);

$neighborhoods = array_values($neighborhoods);


sort($room_types);

sort($property_types);

sort($neighborhoods);


/* ==========================================================
   7. APPLY SEARCH AND FILTERS
   ========================================================== */

$filtered_listings = array();

foreach ($listings as $listing) {

    $name = get_value($listing, "name");

    $property = get_value($listing, "property_type");

    $room = get_value($listing, "room_type");

    $neighborhood = get_value(
        $listing,
        "neighbourhood_cleansed"
    );

    $host = get_value($listing, "host_name");


    /* Combine searchable information */

    $search_text = strtolower(
        $name . " " .
        $property . " " .
        $neighborhood . " " .
        $host
    );


    /* Search filter */

    if (
        $search != "" &&
        strpos($search_text, strtolower($search)) === false
    ) {
        continue;
    }


    /* Room type filter */

    if (
        $room_filter != "" &&
        $room != $room_filter
    ) {
        continue;
    }


    /* Property type filter */

    if (
        $property_filter != "" &&
        $property != $property_filter
    ) {
        continue;
    }


    /* Neighborhood filter */

    if (
        $neighborhood_filter != "" &&
        $neighborhood != $neighborhood_filter
    ) {
        continue;
    }


    $filtered_listings[] = $listing;

}


/* ==========================================================
   8. PAGINATION
   ========================================================== */

$total_listings = count($filtered_listings);

$per_page = 10;

$current_page = isset($_GET["page"]) && is_scalar($_GET["page"])
    ? (int)$_GET["page"]
    : 1;


if ($current_page < 1) {
    $current_page = 1;
}


$total_pages = max(
    1,
    (int)ceil($total_listings / $per_page)
);


if ($current_page > $total_pages) {
    $current_page = $total_pages;
}


$start = ($current_page - 1) * $per_page;


$display_listings = array_slice(
    $filtered_listings,
    $start,
    $per_page
);


/* ==========================================================
   9. KEEP FILTERS WHEN CHANGING PAGES
   ========================================================== */

$query_parameters = array(
    "search" => $search,
    "room_type" => $room_filter,
    "property_type" => $property_filter,
    "neighborhood" => $neighborhood_filter
);


/* Pagination URLs */

$previous_parameters = $query_parameters;

$previous_parameters["page"] = $current_page - 1;


$next_parameters = $query_parameters;

$next_parameters["page"] = $current_page + 1;

?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Listings | Fort Worth Airbnb System</title>

    <link rel="stylesheet" href="dashboard.css">

</head>


<body>


<!-- ======================================================
     SIDEBAR NAVIGATION
     ====================================================== -->

<div class="layout">

    <aside class="side">

        <div class="brand">

            <div class="logo">FW</div>

            <div>
                <b>Fort Worth <span>Airbnb</span></b>
                <small>Pricing &amp; Listing System</small>
            </div>

        </div>


        <nav>

            <a href="dashboard.php">
                Dashboard
            </a>


            <a href="system_overview.php">
                System Overview
            </a>


            <a class="on" href="listings.php">
                Listings
            </a>


            <a href="prediction_center.php">
                Prediction Center
            </a>


            <a class="out" href="../login/login_interface.php?logout=1">
                Sign out
            </a>

        </nav>


        <div class="promo">

            <p>DATA SOURCE</p>

            <small>
                Inside Airbnb
                <br>
                Fort Worth, Texas
            </small>

        </div>

    </aside>


    <!-- ==================================================
         MAIN CONTENT
         ================================================== -->

    <main class="main">


        <!-- TOP HEADER -->

        <header class="top">

            <div class="status ok">
                Administrator Access
            </div>


            <div class="user">

                <span class="date">
                    <?php echo date("F j, Y"); ?>
                </span>


                <div class="av">
                    <?php echo clean_text($adminInitials); ?>
                </div>


                <div>

                    <b>
                        <?php echo clean_text($adminName); ?>
                    </b>

                    <small>
                        <?php echo clean_text($adminRole); ?>
                    </small>

                </div>

            </div>

        </header>


        <!-- PAGE CONTENT -->

        <div class="content">


            <!-- PAGE HEADING -->

            <div class="head">

                <h1>Airbnb Listings</h1>

                <p>
                    Browse, search, and explore Airbnb property
                    listings in Fort Worth, Texas.
                </p>

            </div>


            <!-- CSV ERROR MESSAGE -->

            <?php if (!$csv_loaded) { ?>

                <div class="alert">

                    <strong>Unable to load listing data</strong>

                    The listings CSV file could not be read.
                    Please check that the file exists in the
                    project's data folder.

                </div>

            <?php } ?>


            <!-- ==================================================
                 SUMMARY CARDS
                 ================================================== -->

            <div class="stats">


                <div class="stat">

                    <span class="t">Total Listings</span>

                    <strong>
                        <?php echo number_format(count($listings)); ?>
                    </strong>

                    <small>Records in the dataset</small>

                </div>


                <div class="stat">

                    <span class="t">Filtered Listings</span>

                    <strong>
                        <?php echo number_format($total_listings); ?>
                    </strong>

                    <small>Results based on current filters</small>

                </div>


                <div class="stat">

                    <span class="t">Property Types</span>

                    <strong>
                        <?php echo number_format(count($property_types)); ?>
                    </strong>

                    <small>Different property categories</small>

                </div>


                <div class="stat">

                    <span class="t">Neighborhoods</span>

                    <strong>
                        <?php echo number_format(count($neighborhoods)); ?>
                    </strong>

                    <small>Areas represented in the dataset</small>

                </div>


            </div>


            <!-- ==================================================
                 SEARCH AND FILTERS
                 ================================================== -->

            <div class="panel listings-filter">

                <h3>Search and Filter Listings</h3>


                <form method="GET" action="listings.php">

                    <div class="filter-grid">


                        <!-- SEARCH -->

                        <div class="filter-field">

                            <label for="search">
                                Search Listings
                            </label>

                            <input
                                type="text"
                                id="search"
                                name="search"
                                placeholder="Search listing, property, area, or host..."
                                value="<?php echo clean_text($search); ?>"
                            >

                        </div>


                        <!-- ROOM TYPE -->

                        <div class="filter-field">

                            <label for="room_type">
                                Room Type
                            </label>

                            <select id="room_type" name="room_type">

                                <option value="">
                                    All Room Types
                                </option>


                                <?php foreach ($room_types as $room) { ?>

                                    <option
                                        value="<?php echo clean_text($room); ?>"
                                        <?php if ($room_filter == $room) echo "selected"; ?>
                                    >

                                        <?php echo clean_text($room); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                        <!-- PROPERTY TYPE -->

                        <div class="filter-field">

                            <label for="property_type">
                                Property Type
                            </label>

                            <select id="property_type" name="property_type">

                                <option value="">
                                    All Property Types
                                </option>


                                <?php foreach ($property_types as $property) { ?>

                                    <option
                                        value="<?php echo clean_text($property); ?>"
                                        <?php if ($property_filter == $property) echo "selected"; ?>
                                    >

                                        <?php echo clean_text($property); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                        <!-- NEIGHBORHOOD -->

                        <div class="filter-field">

                            <label for="neighborhood">
                                Neighborhood
                            </label>

                            <select id="neighborhood" name="neighborhood">

                                <option value="">
                                    All Neighborhoods
                                </option>


                                <?php foreach ($neighborhoods as $neighborhood) { ?>

                                    <option
                                        value="<?php echo clean_text($neighborhood); ?>"
                                        <?php if ($neighborhood_filter == $neighborhood) echo "selected"; ?>
                                    >

                                        <?php echo clean_text($neighborhood); ?>

                                    </option>

                                <?php } ?>

                            </select>

                        </div>


                    </div>


                    <div class="filter-actions">

                        <button type="submit" class="filter-button">
                            Apply Filters
                        </button>

                        <a href="listings.php" class="reset-button">
                            Reset
                        </a>

                    </div>

                </form>

            </div>


            <!-- ==================================================
                 LISTING RECORDS TABLE
                 ================================================== -->

            <div class="panel listings-table-panel">


                <div class="table-heading">

                    <div>

                        <h3>Listing Records</h3>

                        <p>

                            Showing
                            <?php echo count($display_listings); ?>

                            of
                            <?php echo number_format($total_listings); ?>

                            listings

                        </p>

                    </div>

                </div>


                <div class="table-scroll">

                    <table class="listings-table">


                        <thead>

                            <tr>

                                <th>Listing ID</th>

                                <th>Listing Name</th>

                                <th>Property Type</th>

                                <th>Room Type</th>

                                <th>Neighborhood</th>

                                <th>Guests</th>

                                <th>Bedrooms</th>

                                <th>Price / Night</th>

                            </tr>

                        </thead>


                        <tbody>


                            <?php if (count($display_listings) > 0) { ?>


                                <?php foreach ($display_listings as $listing) { ?>


                                    <tr>


                                        <td>
                                            <?php echo get_display_value($listing, "id"); ?>
                                        </td>


                                        <td class="listing-name">

                                            <?php

                                            $listing_name = get_value(
                                                $listing,
                                                "name"
                                            );

                                            if ($listing_name == "") {
                                                echo "Unnamed Listing";
                                            } else {
                                                echo clean_text($listing_name);
                                            }

                                            ?>

                                        </td>


                                        <td>
                                            <?php echo get_display_value($listing, "property_type"); ?>
                                        </td>


                                        <td>
                                            <?php echo get_display_value($listing, "room_type"); ?>
                                        </td>


                                        <td>
                                            <?php echo get_display_value($listing, "neighbourhood_cleansed"); ?>
                                        </td>


                                        <td>
                                            <?php echo get_display_value($listing, "accommodates"); ?>
                                        </td>


                                        <td>
                                            <?php echo get_display_value($listing, "bedrooms"); ?>
                                        </td>


                                        <td class="price-cell">

                                            <?php

                                            $price = get_price(
                                                get_value($listing, "price")
                                            );

                                            if ($price !== null) {

                                                echo "$" . number_format(
                                                    $price,
                                                    2
                                                );

                                            } else {

                                                echo "N/A";

                                            }

                                            ?>

                                        </td>


                                    </tr>


                                <?php } ?>


                            <?php } else { ?>


                                <tr>

                                    <td colspan="8" class="empty-table">

                                        No listings found.
                                        Try changing your search
                                        or filters.

                                    </td>

                                </tr>


                            <?php } ?>


                        </tbody>


                    </table>

                </div>


                <!-- ==================================================
                     PAGINATION
                     ================================================== -->

                <?php if ($total_pages > 1) { ?>


                    <div class="pagination">


                        <?php if ($current_page > 1) { ?>

                            <a href="listings.php?<?php echo http_build_query($previous_parameters); ?>">
                                Previous
                            </a>

                        <?php } ?>


                        <span>

                            Page <?php echo $current_page; ?>

                            of <?php echo $total_pages; ?>

                        </span>


                        <?php if ($current_page < $total_pages) { ?>

                            <a href="listings.php?<?php echo http_build_query($next_parameters); ?>">
                                Next
                            </a>

                        <?php } ?>


                    </div>


                <?php } ?>


            </div>


            <!-- PAGE FOOTER -->

            <footer class="overview-footer">

                Fort Worth, Texas Airbnb Pricing and Listing
                Performance Optimization System

                <span>&copy; 2026</span>

            </footer>


        </div>

    </main>

</div>

</body>
</html>
