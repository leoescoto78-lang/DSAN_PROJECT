```php
<?php
session_start();

if (!isset($_SESSION["admin_logged_in"]) || $_SESSION["admin_logged_in"] !== true) {
    header("Location: ../login/login_interface.php");
    exit;
}

/* =========================================
   ADMINISTRATOR INFORMATION
   ========================================= */

$adminName = isset($_SESSION["admin_name"]) && trim($_SESSION["admin_name"]) != ""
    ? trim($_SESSION["admin_name"])
    : "Administrator";

$adminInitials = "";
$nameParts = preg_split('/\s+/', trim($adminName));

foreach ($nameParts as $part) {
    if ($part != "") {
        $adminInitials .= strtoupper(substr($part, 0, 1));
    }
}

$adminInitials = substr($adminInitials, 0, 2);

$adminRole = isset($_SESSION["admin_role"]) && trim($_SESSION["admin_role"]) != ""
    ? trim($_SESSION["admin_role"])
    : "Administrator";

$apiUrl = "http://127.0.0.1:5000";


/* =========================================
   PREDICTION API CONNECTION
   ========================================= */

function call_prediction_api($url, $postData = null) {

    if (!function_exists("curl_init")) {
        return array(
            "success" => false,
            "message" => "PHP cURL is not enabled. Please enable the cURL extension in XAMPP."
        );
    }

    $curl = curl_init();

    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($curl, CURLOPT_TIMEOUT, 30);

    if ($postData !== null) {
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            "Content-Type: application/json"
        ));
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($postData));
    }

    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($response === false) {
        return array(
            "success" => false,
            "message" => "Could not connect to the Python prediction API. " . $curlError
        );
    }

    $result = json_decode($response, true);

    if (!is_array($result)) {
        return array(
            "success" => false,
            "message" => "The prediction API returned an invalid response."
        );
    }

    if ($httpCode >= 400 && !isset($result["message"])) {
        $result["message"] = "The prediction API returned an error.";
    }

    return $result;
}


/* =========================================
   LOAD AVAILABLE LISTINGS
   ========================================= */

$priceListings = array();
$superhostListings = array();
$availabilityListings = array();

$priceListResponse = call_prediction_api(
    $apiUrl . "/listings?model=price"
);

$superhostListResponse = call_prediction_api(
    $apiUrl . "/listings?model=superhost"
);

$availabilityListResponse = call_prediction_api(
    $apiUrl . "/listings?model=availability"
);

if (
    isset($priceListResponse["success"]) &&
    $priceListResponse["success"] === true &&
    isset($priceListResponse["listings"])
) {
    $priceListings = $priceListResponse["listings"];
}

if (
    isset($superhostListResponse["success"]) &&
    $superhostListResponse["success"] === true &&
    isset($superhostListResponse["listings"])
) {
    $superhostListings = $superhostListResponse["listings"];
}

if (
    isset($availabilityListResponse["success"]) &&
    $availabilityListResponse["success"] === true &&
    isset($availabilityListResponse["listings"])
) {
    $availabilityListings = $availabilityListResponse["listings"];
}


/* =========================================
   KEEP SEPARATE PREDICTION RESULTS
   ========================================= */

// Each prediction model has its own saved result.
if (
    !isset($_SESSION["prediction_results"]) ||
    !is_array($_SESSION["prediction_results"])
) {
    $_SESSION["prediction_results"] = array();
}

$predictionResults = $_SESSION["prediction_results"];

$predictionError = "";
$selectedModel = "";
$selectedListingId = "";


/* =========================================
   PROCESS PREDICTION REQUEST
   ========================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["model"])) {

    $selectedModel = $_POST["model"];

    $selectedListingId = isset($_POST["listing_id"])
        ? trim($_POST["listing_id"])
        : "";

    if (
        !in_array(
            $selectedModel,
            array("price", "superhost", "availability")
        )
    ) {

        $predictionError = "Invalid prediction type.";

    } elseif ($selectedListingId == "") {

        $predictionError = "Please search for and select an Airbnb listing.";

    } else {

        $predictionResult = call_prediction_api(
            $apiUrl . "/predict",
            array(
                "model" => $selectedModel,
                "listing_id" => $selectedListingId
            )
        );

        if (
            isset($predictionResult["success"]) &&
            $predictionResult["success"] === true
        ) {

            // Save the result for this model only.
            $_SESSION["prediction_results"][$selectedModel] = $predictionResult;

            // Refresh the results used by the page.
            $predictionResults = $_SESSION["prediction_results"];

        } else {

            $predictionError = isset($predictionResult["message"])
                ? $predictionResult["message"]
                : "The prediction could not be completed.";

        }
    }
}


/* =========================================
   SEARCHABLE LISTING COMBOBOX
   ========================================= */

function display_listing_combobox($listings, $selectedId, $fieldId) {

    $selectedLabel = "";

    echo '<div class="listing-combobox">';

    echo '<input
        type="text"
        id="' . htmlspecialchars($fieldId, ENT_QUOTES, "UTF-8") . '_search"
        class="combobox-input"
        placeholder="Search listing name or ID..."
        autocomplete="off"
        role="combobox"
        aria-autocomplete="list"
        aria-expanded="false"
        aria-controls="' . htmlspecialchars($fieldId, ENT_QUOTES, "UTF-8") . '_options"
    >';

    echo '<input
        type="hidden"
        id="' . htmlspecialchars($fieldId, ENT_QUOTES, "UTF-8") . '_value"
        name="listing_id"
        value=""
    >';

    echo '<div
        class="combobox-options"
        id="' . htmlspecialchars($fieldId, ENT_QUOTES, "UTF-8") . '_options"
        role="listbox"
        style="display:none;"
    >';

    if (count($listings) == 0) {

        echo '<div class="combobox-empty">No listings available.</div>';

    } else {

        foreach ($listings as $listing) {

            $listingId = isset($listing["listing_id"])
                ? $listing["listing_id"]
                : "";

            $label = isset($listing["label"])
                ? $listing["label"]
                : $listingId;

            if ((string)$listingId === (string)$selectedId) {
                $selectedLabel = $label;
            }

            echo '<div
                class="combobox-option"
                role="option"
                aria-selected="false"
                data-value="' .
                    htmlspecialchars($listingId, ENT_QUOTES, "UTF-8") .
                '"
            >' .
                htmlspecialchars($label, ENT_QUOTES, "UTF-8") .
            '</div>';
        }
    }

    echo '</div>';

    echo '<div class="combobox-validation">
        Please select a listing from the search results.
    </div>';

    echo '</div>';
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Prediction Center | Fort Worth Airbnb Analytics</title>

    <link rel="stylesheet" href="dashboard.css">

    <style>

        .prediction-intro {
            margin-bottom: 25px;
        }

        .prediction-intro p {
            color: var(--mute);
            font-size: 13px;
            line-height: 1.7;
            max-width: 780px;
            margin-top: 8px;
        }

        .prediction-notice {
            padding: 15px 17px;
            background: var(--card2);
            border: 1px solid var(--line);
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .prediction-notice strong {
            display: block;
            color: var(--tan);
            font-size: 13px;
            margin-bottom: 5px;
        }

        .prediction-notice p {
            color: var(--mute);
            font-size: 12px;
            line-height: 1.7;
            margin: 0;
        }

        .prediction-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .prediction-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 22px;
            min-width: 0;
        }

        .prediction-card.full {
            grid-column: 1 / -1;
        }

        .prediction-card-header {
            display: flex;
            align-items: flex-start;
            gap: 13px;
            margin-bottom: 13px;
        }

        .prediction-icon {
            width: 43px;
            height: 43px;
            min-width: 43px;
            border-radius: 10px;
            background: var(--card2);
            color: var(--tan);
            border: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            font-weight: 700;
        }

        .prediction-card-header h3 {
            color: var(--tan);
            font-size: 16px;
            margin: 2px 0 5px;
        }

        .prediction-card-header p {
            color: var(--mute);
            font-size: 11px;
            line-height: 1.5;
            margin: 0;
        }

        .prediction-tag {
            display: inline-block;
            font-size: 10px;
            font-weight: 700;
            color: var(--tan);
            background: var(--card2);
            border: 1px solid var(--line);
            padding: 5px 9px;
            border-radius: 20px;
            margin-bottom: 15px;
        }

        .prediction-description {
            color: var(--mute);
            font-size: 12px;
            line-height: 1.7;
            margin-bottom: 18px;
        }

        .prediction-form {
            display: flex;
            flex-direction: column;
            gap: 13px;
        }

        .prediction-field {
            min-width: 0;
        }

        .prediction-field label {
            display: block;
            color: var(--beige);
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        /* SEARCHABLE COMBOBOX */

        .listing-combobox {
            position: relative;
            width: 100%;
        }

        .combobox-input {
            width: 100%;
            min-height: 42px;
            padding: 9px 35px 9px 11px;
            border: 1px solid var(--line);
            border-radius: 7px;
            background: var(--bg);
            color: var(--beige);
            font-size: 12px;
            outline: none;
            box-sizing: border-box;
        }

        .combobox-input::placeholder {
            color: var(--mute);
            opacity: 0.8;
        }

        .combobox-input:focus {
            border-color: var(--tan);
        }

        .combobox-options {
            position: absolute;
            top: calc(100% + 5px);
            left: 0;
            right: 0;
            max-height: 230px;
            overflow-y: auto;
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 7px;
            z-index: 100;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        .combobox-option {
            padding: 10px 12px;
            color: var(--beige);
            font-size: 12px;
            line-height: 1.5;
            cursor: pointer;
            border-bottom: 1px solid var(--line);
        }

        .combobox-option:last-child {
            border-bottom: none;
        }

        .combobox-option:hover,
        .combobox-option.active {
            background: var(--card2);
            color: var(--tan);
        }

        .combobox-empty {
            padding: 12px;
            color: var(--mute);
            font-size: 12px;
        }

        .combobox-validation {
            display: none;
            color: #e98c83;
            font-size: 10px;
            margin-top: 6px;
        }

        .listing-combobox.invalid .combobox-input {
            border-color: #e98c83;
        }

        .listing-combobox.invalid .combobox-validation {
            display: block;
        }

        .field-help {
            display: block;
            color: var(--mute);
            font-size: 10px;
            line-height: 1.6;
            margin-top: 7px;
        }

        .prediction-button {
            width: 100%;
            border: none;
            border-radius: 7px;
            padding: 12px 15px;
            background: var(--brown);
            color: #ffffff;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .prediction-button:hover {
            background: var(--tan);
            color: var(--bg);
        }

        .prediction-result {
            margin-top: 18px;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 9px;
            background: var(--bg);
        }

        .prediction-result h4 {
            color: var(--tan);
            font-size: 12px;
            margin-bottom: 10px;
        }

        .result-value {
            color: var(--beige);
            font-size: 25px;
            font-weight: 700;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .result-detail {
            color: var(--mute);
            font-size: 11px;
            line-height: 1.7;
            margin-top: 7px;
        }

        .prediction-error {
            padding: 13px 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            background: rgba(224, 103, 92, 0.12);
            border: 1px solid rgba(224, 103, 92, 0.4);
            color: #e98c83;
            font-size: 12px;
            line-height: 1.6;
        }

        .prediction-footer {
            color: var(--mute);
            font-size: 11px;
            text-align: center;
            padding: 12px 0 5px;
            line-height: 1.7;
        }

        @media (max-width: 1000px) {
            .prediction-grid {
                grid-template-columns: 1fr;
            }

            .prediction-card.full {
                grid-column: auto;
            }
        }

        @media (max-width: 600px) {
            .prediction-card {
                padding: 17px;
            }
        }

    </style>

</head>

<body>

<div class="layout">

    <aside class="side">

        <div class="brand">
            <div class="logo">F</div>

            <div>
                <b>Fort Worth</b>
                <small>Airbnb Analytics</small>
            </div>
        </div>


            <nav>
                <a href="dashboard.php">Dashboard</a>
                <a href="system_overview.php">System Overview</a>
                <a href="listings.php">Listings</a>
                <a href="prediction_center.php" class="on">Prediction Center</a>
                <a href="../login/login_interface.php?logout=1" class="out">Sign Out</a>
            </nav>


    </aside>


    <main class="main">

        <header class="top">

            <div class="status ok">
                Analytics System
            </div>

            <div class="user">

                <div>
                    <b><?php echo htmlspecialchars($adminName, ENT_QUOTES, "UTF-8"); ?></b>
                    <small><?php echo htmlspecialchars($adminRole, ENT_QUOTES, "UTF-8"); ?></small>
                </div>

                <div class="av">
                    <?php echo htmlspecialchars($adminInitials, ENT_QUOTES, "UTF-8"); ?>
                </div>

            </div>

        </header>


        <section class="content">

            <div class="head prediction-intro">

                <h1>Prediction Center</h1>

                <p>
                    Use the trained machine learning models to generate predictions
                    for existing Airbnb listings in Fort Worth, Texas. Search for a
                    listing by its name or ID to estimate its nightly price,
                    Superhost classification, or availability during the next 90 days.
                </p>

            </div>


            <div class="prediction-notice">

                <strong>Using Existing Airbnb Listings</strong>

                <p>
                    Search and select a listing from the corresponding model dataset.
                    The system uses the saved machine learning model and prepared
                    listing features to generate a prediction. The models are not
                    retrained during this process. Previous prediction results are
                    retained separately for each model during your login session.
                </p>

            </div>


            <?php if ($predictionError != "") { ?>

                <div class="prediction-error">
                    <?php echo htmlspecialchars($predictionError, ENT_QUOTES, "UTF-8"); ?>
                </div>

            <?php } ?>


            <div class="prediction-grid">


                <!-- NIGHTLY PRICE PREDICTION -->

                <div class="prediction-card">

                    <div class="prediction-card-header">

                        <div class="prediction-icon">$</div>

                        <div>
                            <h3>Nightly Price Prediction</h3>
                            <p>Estimate the advertised nightly price of a listing.</p>
                        </div>

                    </div>

                    <span class="prediction-tag">Linear Regression</span>

                    <p class="prediction-description">
                        Select an existing property to estimate its advertised
                        nightly price in US dollars using the trained price
                        regression model.
                    </p>

                    <form method="POST" class="prediction-form">

                        <input type="hidden" name="model" value="price">

                        <div class="prediction-field">

                            <label for="price_listing_search">
                                Search Airbnb Listing
                            </label>

                            <?php
                            display_listing_combobox(
                                $priceListings,
                                $selectedModel == "price" ? $selectedListingId : "",
                                "price_listing"
                            );
                            ?>

                            <span class="field-help">
                                Type a listing name or listing ID, then select
                                an option from the search results.
                            </span>

                        </div>

                        <button type="submit" class="prediction-button">
                            Predict Nightly Price
                        </button>

                    </form>


                    <?php if (
                        isset($predictionResults["price"]) &&
                        is_array($predictionResults["price"])
                    ) { ?>

                        <div class="prediction-result">

                            <h4>Latest Price Prediction Result</h4>

                            <div class="result-value">
                                $<?php echo number_format(
                                    $predictionResults["price"]["prediction"],
                                    2
                                ); ?>
                            </div>

                            <p class="result-detail">
                                Estimated advertised nightly price in USD.

                                <br>

                                Listing ID:
                                <?php echo htmlspecialchars(
                                    $predictionResults["price"]["listing_id"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </p>

                        </div>

                    <?php } ?>

                </div>



                <!-- SUPERHOST CLASSIFICATION -->

                <div class="prediction-card">

                    <div class="prediction-card-header">

                        <div class="prediction-icon">★</div>

                        <div>
                            <h3>Superhost Classification</h3>
                            <p>Estimate the listing host's Superhost classification.</p>
                        </div>

                    </div>

                    <span class="prediction-tag">XGBoost Classification</span>

                    <p class="prediction-description">
                        Select an existing listing to estimate whether its host
                        is classified as a Superhost based on the trained
                        classification model.
                    </p>

                    <form method="POST" class="prediction-form">

                        <input type="hidden" name="model" value="superhost">

                        <div class="prediction-field">

                            <label for="superhost_listing_search">
                                Search Airbnb Listing
                            </label>

                            <?php
                            display_listing_combobox(
                                $superhostListings,
                                $selectedModel == "superhost" ? $selectedListingId : "",
                                "superhost_listing"
                            );
                            ?>

                            <span class="field-help">
                                Type a listing name or listing ID, then select
                                an option from the search results.
                            </span>

                        </div>

                        <button type="submit" class="prediction-button">
                            Predict Superhost Status
                        </button>

                    </form>


                    <?php if (
                        isset($predictionResults["superhost"]) &&
                        is_array($predictionResults["superhost"])
                    ) { ?>

                        <div class="prediction-result">

                            <h4>Latest Superhost Prediction Result</h4>

                            <div class="result-value">
                                <?php echo htmlspecialchars(
                                    $predictionResults["superhost"]["classification"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>
                            </div>

                            <p class="result-detail">

                                Estimated probability:
                                <?php echo number_format(
                                    $predictionResults["superhost"]["probability"] * 100,
                                    2
                                ); ?>%

                                <br>

                                Classification threshold:
                                <?php echo number_format(
                                    $predictionResults["superhost"]["threshold"],
                                    2
                                ); ?>

                                <br>

                                Listing ID:
                                <?php echo htmlspecialchars(
                                    $predictionResults["superhost"]["listing_id"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>

                            </p>

                        </div>

                    <?php } ?>

                </div>



                <!-- AVAILABILITY PREDICTION -->

                <div class="prediction-card full">

                    <div class="prediction-card-header">

                        <div class="prediction-icon">▦</div>

                        <div>
                            <h3>Availability Prediction</h3>
                            <p>Estimate available nights during the next 90 days.</p>
                        </div>

                    </div>

                    <span class="prediction-tag">Random Forest Regression</span>

                    <p class="prediction-description">
                        Select an existing listing with the required historical
                        calendar information. The model estimates the number of
                        nights the property may be available during the next
                        90-day period.
                    </p>

                    <form method="POST" class="prediction-form">

                        <input type="hidden" name="model" value="availability">

                        <div class="prediction-field">

                            <label for="availability_listing_search">
                                Search Airbnb Listing
                            </label>

                            <?php
                            display_listing_combobox(
                                $availabilityListings,
                                $selectedModel == "availability" ? $selectedListingId : "",
                                "availability_listing"
                            );
                            ?>

                            <span class="field-help">
                                Type a listing name or listing ID, then select
                                an option from the search results. This dataset
                                contains listings with the required historical
                                feature and target calendar coverage.
                            </span>

                        </div>

                        <button type="submit" class="prediction-button">
                            Predict Next 90-Day Availability
                        </button>

                    </form>


                    <?php if (
                        isset($predictionResults["availability"]) &&
                        is_array($predictionResults["availability"])
                    ) { ?>

                        <div class="prediction-result">

                            <h4>Latest Availability Prediction Result</h4>

                            <div class="result-value">
                                <?php echo number_format(
                                    $predictionResults["availability"]["prediction"],
                                    1
                                ); ?> nights
                            </div>

                            <p class="result-detail">

                                Estimated available nights out of the next 90 days.

                                <br>

                                Listing ID:
                                <?php echo htmlspecialchars(
                                    $predictionResults["availability"]["listing_id"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                ); ?>

                            </p>

                        </div>

                    <?php } ?>

                </div>

            </div>


            <div class="prediction-footer">

                Predictions are estimates generated from the trained models
                and historical Airbnb listing data. Actual listing performance
                and availability may vary.

            </div>

        </section>

    </main>

</div>


<script>

/* =========================================
   SEARCHABLE LISTING COMBOBOX
   ========================================= */

document.addEventListener("DOMContentLoaded", function() {

    var comboboxes = document.querySelectorAll(".listing-combobox");

    for (var i = 0; i < comboboxes.length; i++) {

        (function(combobox) {

            var searchInput = combobox.querySelector(".combobox-input");
            var hiddenInput = combobox.querySelector("input[type='hidden']");
            var optionsBox = combobox.querySelector(".combobox-options");
            var options = combobox.querySelectorAll(".combobox-option");

            var activeIndex = -1;


            function showOptions() {
                optionsBox.style.display = "block";
                searchInput.setAttribute("aria-expanded", "true");
            }


            function hideOptions() {
                optionsBox.style.display = "none";
                searchInput.setAttribute("aria-expanded", "false");
                activeIndex = -1;
            }


            function filterOptions() {

                var searchText = searchInput.value.toLowerCase().trim();
                var visibleCount = 0;

                for (var j = 0; j < options.length; j++) {

                    var option = options[j];
                    var optionText = option.textContent.toLowerCase();

                    if (optionText.indexOf(searchText) !== -1) {

                        option.style.display = "block";
                        visibleCount++;

                    } else {

                        option.style.display = "none";

                    }

                    option.classList.remove("active");
                }

                var emptyMessage = optionsBox.querySelector(".combobox-empty");

                if (visibleCount === 0) {

                    if (!emptyMessage) {

                        emptyMessage = document.createElement("div");
                        emptyMessage.className = "combobox-empty";
                        emptyMessage.textContent = "No matching listings found.";

                        optionsBox.appendChild(emptyMessage);

                    } else {

                        emptyMessage.style.display = "block";

                    }

                } else if (emptyMessage) {

                    emptyMessage.style.display = "none";

                }

                activeIndex = -1;
                showOptions();
            }


            function selectOption(option) {

                if (!option) {
                    return;
                }

                var selectedValue = option.getAttribute("data-value");

                hiddenInput.value = selectedValue;
                searchInput.value = option.textContent.trim();

                combobox.classList.remove("invalid");

                for (var j = 0; j < options.length; j++) {
                    options[j].setAttribute("aria-selected", "false");
                }

                option.setAttribute("aria-selected", "true");

                hideOptions();
            }


            // Show all listings when the user clicks the search field.
            searchInput.addEventListener("focus", function() {
                filterOptions();
            });


            // Search listings as the user types.
            searchInput.addEventListener("input", function() {

                // Clear the previous selection when the user changes the text.
                hiddenInput.value = "";

                combobox.classList.remove("invalid");

                filterOptions();

            });


            // Select a listing when the user clicks a search result.
            optionsBox.addEventListener("click", function(event) {

                var target = event.target;

                if (target.classList.contains("combobox-option")) {
                    selectOption(target);
                }

            });


            // Keyboard navigation.
            searchInput.addEventListener("keydown", function(event) {

                var visibleOptions = [];

                for (var j = 0; j < options.length; j++) {

                    if (options[j].style.display !== "none") {
                        visibleOptions.push(options[j]);
                    }

                }

                if (event.key === "ArrowDown") {

                    event.preventDefault();

                    if (optionsBox.style.display === "none") {
                        filterOptions();
                        return;
                    }

                    if (visibleOptions.length > 0) {

                        activeIndex++;

                        if (activeIndex >= visibleOptions.length) {
                            activeIndex = 0;
                        }

                        for (var k = 0; k < visibleOptions.length; k++) {
                            visibleOptions[k].classList.remove("active");
                        }

                        visibleOptions[activeIndex].classList.add("active");
                        visibleOptions[activeIndex].scrollIntoView({
                            block: "nearest"
                        });

                    }

                } else if (event.key === "ArrowUp") {

                    event.preventDefault();

                    if (visibleOptions.length > 0) {

                        activeIndex--;

                        if (activeIndex < 0) {
                            activeIndex = visibleOptions.length - 1;
                        }

                        for (var k = 0; k < visibleOptions.length; k++) {
                            visibleOptions[k].classList.remove("active");
                        }

                        visibleOptions[activeIndex].classList.add("active");
                        visibleOptions[activeIndex].scrollIntoView({
                            block: "nearest"
                        });

                    }

                } else if (event.key === "Enter") {

                    if (
                        optionsBox.style.display !== "none" &&
                        activeIndex >= 0 &&
                        visibleOptions[activeIndex]
                    ) {

                        event.preventDefault();
                        selectOption(visibleOptions[activeIndex]);

                    }

                } else if (event.key === "Escape") {

                    hideOptions();

                }

            });


            // Close the results when clicking outside the combobox.
            document.addEventListener("click", function(event) {

                if (!combobox.contains(event.target)) {
                    hideOptions();
                }

            });


            // Restore a selected listing after a form submission.
            if (hiddenInput.value != "") {

                for (var j = 0; j < options.length; j++) {

                    if (
                        options[j].getAttribute("data-value") === hiddenInput.value
                    ) {

                        searchInput.value = options[j].textContent.trim();
                        break;

                    }

                }

            }

        })(comboboxes[i]);

    }


    /* =====================================
       CHECK LISTING SELECTION BEFORE SUBMIT
       ===================================== */

    var predictionForms = document.querySelectorAll(".prediction-form");

    for (var i = 0; i < predictionForms.length; i++) {

        predictionForms[i].addEventListener("submit", function(event) {

            var combobox = this.querySelector(".listing-combobox");
            var hiddenInput = combobox.querySelector("input[type='hidden']");

            if (hiddenInput.value === "") {

                event.preventDefault();

                combobox.classList.add("invalid");

                var searchInput = combobox.querySelector(".combobox-input");

                searchInput.focus();

                combobox.querySelector(".combobox-validation").textContent =
                    "Please search for and select a listing from the results.";

            }

        });

    }

});

</script>

</body>
</html>