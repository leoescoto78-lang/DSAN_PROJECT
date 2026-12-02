
<?php
session_start();

/* ==========================================================
   FORT WORTH AIRBNB ANALYTICS SYSTEM
   DASHBOARD OVERVIEW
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
   2. DATASET FILE LOCATION
   ========================================================== */

$csvFile = dirname(__FILE__) . '/../data/listings.csv';


/* ==========================================================
   3. HELPER FUNCTIONS
   ========================================================== */

function clean_price($value) {

    $value = str_replace(array('$', ','), '', $value);

    return is_numeric($value) ? (float)$value : null;

}


function median_of($numbers) {

    $n = count($numbers);

    if ($n == 0) {
        return 0;
    }

    sort($numbers);

    $mid = (int)floor($n / 2);

    if ($n % 2 == 1) {
        return $numbers[$mid];
    }

    return ($numbers[$mid - 1] + $numbers[$mid]) / 2;

}


function col($row, $index) {

    return ($index !== false && isset($row[$index]))
        ? trim($row[$index])
        : '';

}


function print_bars($data, $isMoney) {

    if (count($data) == 0) {

        echo '<p class="empty">No data available for this chart.</p>';

        return;

    }

    $max = max($data);

    foreach ($data as $label => $value) {

        $width = $max > 0
            ? round(($value / $max) * 100)
            : 0;

        $text = $isMoney
            ? '$' . number_format($value, 2)
            : number_format($value);

        echo '<div class="bar-row">';

        echo '<span class="bar-label">'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8')
            . '</span>';

        echo '<div class="bar-track">';

        echo '<div class="bar-fill" style="width:'
            . $width
            . '%"></div>';

        echo '</div>';

        echo '<span class="bar-value">'
            . $text
            . '</span>';

        echo '</div>';

    }

}


/* ==========================================================
   4. INITIALIZE DASHBOARD VARIABLES
   ========================================================== */

$hasData = false;
$dataError = '';

$total = 0;

$prices = array();

$roomSum = array();
$roomCount = array();

$propertyCounts = array();
$areaCounts = array();

$avgPrice = 0;
$medianPrice = 0;

$roomAvg = array();


$bins = array(
    'Under $50',
    '$50-99',
    '$100-149',
    '$150-199',
    '$200-299',
    '$300-499',
    '$500+'
);

$binCounts = array();

foreach ($bins as $label) {
    $binCounts[$label] = 0;
}


/* ==========================================================
   5. READ LISTINGS DATASET
   ========================================================== */

if (!file_exists($csvFile)) {

    $dataError = 'The listings.csv file could not be found.';

} else {

    $fh = fopen($csvFile, 'r');

    if ($fh === false) {

        $dataError = 'The listings.csv file could not be opened.';

    } else {

        $header = fgetcsv($fh);

        if ($header) {

            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);

            foreach ($header as $key => $value) {
                $header[$key] = trim($value);
            }


            $iPrice = array_search('price', $header);
            $iRoom = array_search('room_type', $header);
            $iProp = array_search('property_type', $header);
            $iArea = array_search('neighbourhood_cleansed', $header);


            if (
                $iPrice === false ||
                $iRoom === false ||
                $iProp === false ||
                $iArea === false
            ) {

                $dataError = 'The listings.csv file is missing required columns.';

            } else {

                while (($row = fgetcsv($fh)) !== false) {

                    if (count($row) == 1 && trim($row[0]) == '') {
                        continue;
                    }

                    $total++;

                    $price = clean_price(col($row, $iPrice));

                    $room = col($row, $iRoom);
                    $prop = col($row, $iProp);
                    $area = col($row, $iArea);


                    /* PRICE INFORMATION */

                    if ($price !== null && $price > 0) {

                        $prices[] = $price;


                        if ($price < 50) {

                            $binCounts['Under $50']++;

                        } elseif ($price < 100) {

                            $binCounts['$50-99']++;

                        } elseif ($price < 150) {

                            $binCounts['$100-149']++;

                        } elseif ($price < 200) {

                            $binCounts['$150-199']++;

                        } elseif ($price < 300) {

                            $binCounts['$200-299']++;

                        } elseif ($price < 500) {

                            $binCounts['$300-499']++;

                        } else {

                            $binCounts['$500+']++;

                        }


                        if ($room != '') {

                            if (!isset($roomSum[$room])) {

                                $roomSum[$room] = 0;
                                $roomCount[$room] = 0;

                            }

                            $roomSum[$room] += $price;
                            $roomCount[$room]++;

                        }

                    }


                    /* PROPERTY TYPE INFORMATION */

                    if ($prop != '') {

                        if (!isset($propertyCounts[$prop])) {
                            $propertyCounts[$prop] = 0;
                        }

                        $propertyCounts[$prop]++;

                    }


                    /* NEIGHBORHOOD INFORMATION */

                    if ($area != '') {

                        if (!isset($areaCounts[$area])) {
                            $areaCounts[$area] = 0;
                        }

                        $areaCounts[$area]++;

                    }

                }


                $hasData = ($total > 0);

                if (!$hasData) {
                    $dataError = 'The listings.csv file contains no listing records.';
                }

            }

        } else {

            $dataError = 'The listings.csv file is empty or has no valid header.';

        }

        fclose($fh);

    }

}


/* ==========================================================
   6. COMPUTE DASHBOARD STATISTICS
   ========================================================== */

if ($hasData && count($prices) > 0) {

    $avgPrice = array_sum($prices) / count($prices);

    $medianPrice = median_of($prices);

}


foreach ($roomSum as $room => $sum) {

    $roomAvg[$room] = $sum / $roomCount[$room];

}


arsort($roomAvg);
arsort($propertyCounts);
arsort($areaCounts);


$propertyTop = array_slice($propertyCounts, 0, 6, true);

$areaTop = array_slice($areaCounts, 0, 8, true);

$maxBin = max($binCounts);

$validPriceCount = count($prices);


/* ==========================================================
   7. ADMINISTRATOR INFORMATION
   ========================================================== */

$adminName = 'Administrator';
$adminInitials = 'AD';

if (isset($_SESSION['admin_name']) && trim($_SESSION['admin_name']) != '') {

    $adminName = trim($_SESSION['admin_name']);

    $nameParts = explode(' ', $adminName);

    $adminInitials = strtoupper(substr($nameParts[0], 0, 1));

    if (isset($nameParts[1])) {
        $adminInitials .= strtoupper(substr($nameParts[1], 0, 1));
    }

}

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard | Fort Worth Airbnb Analytics System</title>

    <link rel="stylesheet" href="dashboard.css">

</head>

<body>

    <!-- PAGE LOADER -->

    <div id="loader">
        <div class="spinner"></div>
        <p>Loading...</p>
    </div>


    <!-- ======================================================
         SIDEBAR NAVIGATION
         ====================================================== -->

    <aside class="side">

        <div class="brand">

            <div class="logo">FW</div>

            <div>
                <b>Fort Worth <span>Airbnb</span></b>
                <small>Pricing &amp; Listing System</small>
            </div>

        </div>


        <nav>

            <a class="on" href="dashboard.php">
                Dashboard
            </a>

            <a href="system_overview.php">
                System Overview
            </a>

            <a href="listings.php">
                Listings
            </a>

            <a href="prediction_center.php">
                Prediction Center
            </a>

            <a class="out" href="../login/login_interface.php?logout=1">
                Sign out
            </a>

        </nav>


        <!-- DATA SOURCE -->

        <div class="promo">

            <p>DATA SOURCE</p>

            <small>
                Inside Airbnb
                <br>
                Fort Worth, Texas
            </small>

        </div>

    </aside>


    <!-- ======================================================
         MAIN DASHBOARD
         ====================================================== -->

    <div class="main">


        <!-- TOP HEADER -->

        <header class="top">

            <div class="status <?php echo $hasData ? 'ok' : 'warn'; ?>">

                <?php

                echo $hasData
                    ? 'Dataset connected'
                    : 'Dataset unavailable';

                ?>

            </div>


            <div class="user">

                <span class="date">
                    <?php echo date('F j, Y'); ?>
                </span>

                <div class="av">
                    <?php echo htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8'); ?>
                </div>

                <div>

                    <b>
                        <?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>
                    </b>

                    <small>Administrator</small>

                </div>

            </div>

        </header>


        <!-- MAIN CONTENT -->

        <main class="content">


            <!-- ==================================================
                 A. WELCOME SECTION
                 ================================================== -->

            <div class="head">

                <h1>Welcome to Fort Worth Airbnb Analytics</h1>

                <p>
                    Explore Fort Worth Airbnb listings, understand advertised
                    nightly prices, and discover insights that support
                    property-related decisions.
                </p>

            </div>


            <!-- ==================================================
                 FORT WORTH HERO BANNER
                 ================================================== -->

            <section class="dashboard-hero"
                style="
                    position: relative;
                    height: 155px;
                    min-height: 155px;
                    max-height: 155px;
                    overflow: hidden;
                    border-radius: 14px;
                    margin-bottom: 20px;
                ">

                <img
                    src="images/fort-worth-banner.jpg"
                    alt="Fort Worth, Texas city view"
                    style="
                        position: absolute;
                        width: 100%;
                        height: 100%;
                        object-fit: cover;
                        object-position: center;
                        top: 0;
                        left: 0;
                    "
                >

                <div class="hero-overlay"
                    style="
                        position: absolute;
                        top: 0;
                        right: 0;
                        bottom: 0;
                        left: 0;
                        display: flex;
                        flex-direction: column;
                        justify-content: center;
                        padding: 18px 25px;
                        background: linear-gradient(
                            90deg,
                            rgba(0, 0, 0, 0.75),
                            rgba(0, 0, 0, 0.15)
                        );
                    ">

                    <span style="
                        font-size: 9px;
                        letter-spacing: 2px;
                        font-weight: bold;
                        margin-bottom: 6px;
                        color: #ffffff;
                    ">
                        FORT WORTH, TEXAS
                    </span>

                    <h2 style="
                        font-size: 21px;
                        line-height: 1.3;
                        margin: 0 0 6px;
                        color: #ffffff;
                    ">
                        Explore the Airbnb Market
                    </h2>

                    <p style="
                        font-size: 11px;
                        line-height: 1.5;
                        margin: 0;
                        max-width: 430px;
                        color: #ffffff;
                    ">
                        Discover listing characteristics, pricing patterns,
                        and property information across Fort Worth.
                    </p>

                </div>

            </section>


            <!-- ==================================================
                 B. SYSTEM INTRODUCTION
                 ================================================== -->

            <section class="panel intro dashboard-intro">

                <div class="intro-layout">

                    <div class="intro-text">

                        <h3>What can you do with this system?</h3>

                        <p>
                            This system helps Airbnb hosts, prospective
                            property owners, and market analysts explore
                            listing characteristics and understand advertised
                            nightly price patterns in Fort Worth, Texas.
                        </p>

                        <p>
                            You can browse listing information, compare
                            property and room types, examine market statistics,
                            and use predictive models to estimate nightly
                            prices, Superhost classification, and listing
                            availability.
                        </p>

                        <p class="note">
                            <strong>About the data:</strong>
                            Information comes from the provided Inside Airbnb
                            dataset. This is a dataset-based analysis, not a
                            live Airbnb service. Advertised nightly prices do
                            not represent confirmed bookings or actual revenue.
                        </p>

                    </div>


                    <div class="intro-image">

                        <img
                            src="images/airbnb-interior.jpg"
                            alt="Modern Airbnb rental interior"
                        >

                    </div>

                </div>

            </section>


            <!-- DATASET ERROR NOTICE -->

            <?php if (!$hasData) { ?>

                <div class="alert">

                    <strong>Dataset unavailable</strong>

                    <p>
                        <?php echo htmlspecialchars($dataError, ENT_QUOTES, 'UTF-8'); ?>
                    </p>

                    <p>
                        Please check that the listings file is located at
                        <code>data/listings.csv</code>.
                    </p>

                </div>

            <?php } ?>


            <!-- ==================================================
                 C. MARKET SUMMARY
                 ================================================== -->

            <section class="head">

                <h2>Market at a Glance</h2>

                <p>
                    These figures summarize the listing records currently
                    available in the dataset.
                </p>

            </section>


            <section class="stats">


                <div class="stat">

                    <div class="t">
                        Total Listings
                    </div>

                    <strong>
                        <?php
                        echo $hasData
                            ? number_format($total)
                            : '&mdash;';
                        ?>
                    </strong>

                    <small>
                        Number of listing records in the dataset
                    </small>

                </div>


                <div class="stat">

                    <div class="t">
                        Average Nightly Price
                    </div>

                    <strong>
                        <?php
                        echo $hasData && $validPriceCount > 0
                            ? '$' . number_format($avgPrice, 2)
                            : '&mdash;';
                        ?>
                    </strong>

                    <small>
                        Average among listings with valid prices
                    </small>

                </div>


                <div class="stat">

                    <div class="t">
                        Median Nightly Price
                    </div>

                    <strong>
                        <?php
                        echo $hasData && $validPriceCount > 0
                            ? '$' . number_format($medianPrice, 2)
                            : '&mdash;';
                        ?>
                    </strong>

                    <small>
                        Middle value of valid listing prices
                    </small>

                </div>


                <div class="stat">

                    <div class="t">
                        Neighborhoods
                    </div>

                    <strong>
                        <?php
                        echo $hasData
                            ? number_format(count($areaCounts))
                            : '&mdash;';
                        ?>
                    </strong>

                    <small>
                        Distinct neighborhoods with recorded listings
                    </small>

                </div>


            </section>


            <!-- PRICE DATA COVERAGE -->

            <?php if ($hasData) { ?>

                <p class="empty">
                    Price information is available for
                    <strong><?php echo number_format($validPriceCount); ?></strong>
                    out of
                    <strong><?php echo number_format($total); ?></strong>
                    listing records.
                    Listings with missing or invalid prices are excluded
                    from price calculations.
                </p>

            <?php } ?>


            <!-- ==================================================
                 D. MARKET INSIGHTS
                 ================================================== -->

            <section class="head">

                <h2>Market Insights</h2>

                <p>
                    Explore the distribution of advertised prices, room types,
                    property types, and neighborhoods in the dataset.
                </p>

            </section>


            <section class="charts">


                <!-- NIGHTLY PRICE DISTRIBUTION -->

                <div class="panel">

                    <h3>Nightly Price Distribution</h3>

                    <p class="empty">
                        Shows how many listings fall within each advertised
                        nightly price range. Taller bars represent ranges
                        containing more listings.
                    </p>

                    <?php if ($hasData && $validPriceCount > 0) { ?>

                        <div class="cols">

                            <?php foreach ($binCounts as $label => $count) {

                                $h = $maxBin > 0
                                    ? round(($count / $maxBin) * 100)
                                    : 0;

                            ?>

                                <div class="col">

                                    <span class="cv">
                                        <?php echo number_format($count); ?>
                                    </span>

                                    <div
                                        class="cbar"
                                        style="height:<?php echo $h; ?>%"
                                    ></div>

                                    <span class="cl">
                                        <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?>
                                    </span>

                                </div>

                            <?php } ?>

                        </div>

                    <?php } else { ?>

                        <p class="empty">
                            No valid price information is available.
                        </p>

                    <?php } ?>

                </div>


                <!-- AVERAGE PRICE BY ROOM TYPE -->

                <div class="panel">

                    <h3>Average Nightly Price by Room Type</h3>

                    <p class="empty">
                        Compares the average advertised nightly price of
                        different room types. Higher values indicate higher
                        average listed prices.
                    </p>

                    <?php

                    if ($hasData) {

                        print_bars($roomAvg, true);

                    } else {

                        echo '<p class="empty">No data available.</p>';

                    }

                    ?>

                </div>


                <!-- LISTINGS BY PROPERTY TYPE -->

                <div class="panel">

                    <h3>Listings by Property Type</h3>

                    <p class="empty">
                        Displays the six most common property types based
                        on the number of listing records.
                    </p>

                    <?php

                    if ($hasData) {

                        print_bars($propertyTop, false);

                    } else {

                        echo '<p class="empty">No data available.</p>';

                    }

                    ?>

                </div>


                <!-- LISTINGS BY NEIGHBORHOOD -->

                <div class="panel">

                    <h3>Listings by Neighborhood</h3>

                    <p class="empty">
                        Displays the eight neighborhoods with the most
                        listing records in the dataset.
                    </p>

                    <?php

                    if ($hasData) {

                        print_bars($areaTop, false);

                    } else {

                        echo '<p class="empty">No data available.</p>';

                    }

                    ?>

                </div>


            </section>


            <!-- ==================================================
                 E. WHERE TO GO NEXT
                 ================================================== -->

            <section class="panel intro">

                <h3>Explore More Features</h3>

                <p>
                    Use the navigation menu to explore the system's other
                    features.
                </p>

                <p>
                    <strong>System Overview:</strong>
                    Learn about the system's purpose, objectives, data,
                    and main functions.
                </p>

                <p>
                    <strong>Listings:</strong>
                    Browse, search, and filter the available Airbnb listing
                    records.
                </p>

                <p>
                    <strong>Prediction Center:</strong>
                    Generate estimates using the system's three trained models.
                </p>

            </section>


            <!-- DASHBOARD DISCLAIMER -->

            <p class="empty">
                <strong>Important:</strong>
                The displayed statistics describe the supplied dataset.
                Predictive results are estimates based on historical listing
                information and should not be treated as guaranteed outcomes.
            </p>


        </main>

    </div>


    <!-- ======================================================
         PAGE LOADER AND NAVIGATION
         ====================================================== -->

    <script>

        var loader = document.getElementById('loader');

        var links = document.querySelectorAll('nav a');

        for (var i = 0; i < links.length; i++) {

            links[i].addEventListener('click', function (event) {

                var href = this.getAttribute('href');

                if (href && href !== '#') {

                    loader.classList.add('show');

                }

            });

        }


        window.addEventListener('pageshow', function () {

            loader.classList.remove('show');

        });

    </script>

</body>

</html>
