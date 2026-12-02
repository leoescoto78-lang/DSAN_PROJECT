
<?php
session_start();

/* ==========================================================
   FORT WORTH AIRBNB ANALYTICS SYSTEM
   SYSTEM OVERVIEW PAGE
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

$adminName = 'Administrator';
$adminInitials = 'AD';
$adminRole = 'Administrator';

if (isset($_SESSION['admin_name']) && trim($_SESSION['admin_name']) != '') {

    $adminName = trim($_SESSION['admin_name']);
    $nameParts = preg_split('/\s+/', $adminName);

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

    <title>System Overview | Fort Worth Airbnb System</title>

    <link rel="stylesheet" href="dashboard.css">

    <!-- SYSTEM OVERVIEW PAGE-SPECIFIC STYLES -->
    <style>

        /* TOP HEADER AND PROFILE */

        .top {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }

        .top .status {
            flex-shrink: 0;
        }

        .top .user {
            display: flex !important;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            min-width: 0;
            max-width: 100%;
            flex: 0 1 auto;
        }

        .top .user .date {
            white-space: nowrap;
            flex-shrink: 0;
        }

        .top .user .av {
            flex: 0 0 42px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .profile-details {
            min-width: 0;
            width: 145px;
            max-width: 145px;
        }

        .profile-details b {
            display: block;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .profile-details small {
            display: block;
            white-space: nowrap;
        }


        /* ABOUT THE SYSTEM LAYOUT */

        .overview-intro {
            overflow: hidden;
        }

        .overview-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(260px, 36%);
            align-items: center;
            gap: 32px;
        }

        .overview-text {
            min-width: 0;
        }

        .overview-text h2 {
            margin-top: 0;
        }

        .overview-text p:last-child {
            margin-bottom: 0;
        }

        .overview-image-container {
            width: 100%;
            min-width: 0;
        }

        .overview-image-frame {
            width: 100%;
            height: 225px;
            overflow: hidden;
            border-radius: 13px;
            border: 1px solid var(--line);
            background: #211b16;
        }

        .overview-image-frame img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        .overview-image-caption {
            margin: 9px 0 0;
            text-align: center;
            font-size: 11px;
            color: var(--mute);
        }


        /* RESPONSIVE LAYOUT */

        @media (max-width: 900px) {

            .overview-layout {
                grid-template-columns: minmax(0, 1fr);
                gap: 22px;
            }

            .overview-image-container {
                max-width: 100%;
            }

            .overview-image-frame {
                height: 230px;
            }

        }

        @media (max-width: 700px) {

            .top {
                flex-wrap: wrap;
            }

            .top .user {
                margin-left: auto;
            }

            .top .user .date {
                display: none;
            }

            .profile-details {
                width: 125px;
                max-width: 125px;
            }

        }

        @media (max-width: 480px) {

            .overview-image-frame {
                height: 190px;
            }

            .profile-details {
                width: 110px;
                max-width: 110px;
            }

        }

    </style>

</head>

<body>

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

        <a href="dashboard.php">
            Dashboard
        </a>

        <a class="on" href="system_overview.php">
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
     MAIN CONTENT
     ====================================================== -->

<div class="main">


    <!-- TOP HEADER -->

    <header class="top">

        <div class="status ok">
            Administrator Access
        </div>

        <div class="user">

            <span class="date">
                <?php echo date('F j, Y'); ?>
            </span>

            <div class="av">
                <?php echo htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8'); ?>
            </div>

            <div class="profile-details">

                <b title="<?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8'); ?>
                </b>

                <small>
                    <?php echo htmlspecialchars($adminRole, ENT_QUOTES, 'UTF-8'); ?>
                </small>

            </div>

        </div>

    </header>


    <!-- PAGE CONTENT -->

    <main class="content">


        <!-- A. PAGE HEADER -->

        <div class="head">

            <h1>System Overview</h1>

            <p>
                Learn about the purpose, objectives, features,
                and workflow of the Fort Worth Airbnb
                analytics system.
            </p>

        </div>


        <!-- B. ABOUT THE SYSTEM -->

        <section class="panel overview-intro">

            <div class="overview-label">
                ABOUT THE PROJECT
            </div>

            <div class="overview-layout">

                <div class="overview-text">

                    <h2>
                        Fort Worth, Texas Airbnb Pricing and Listing
                        Performance Optimization System
                    </h2>

                    <p>
                        The system is a web-based data analytics and
                        machine learning application designed to examine
                        Airbnb listings in Fort Worth, Texas, USA.
                    </p>

                    <p>
                        It analyzes property characteristics, advertised
                        nightly prices, host information, and calendar
                        availability. Through data visualization and
                        machine learning, the system provides three
                        prediction capabilities: estimating nightly
                        listing prices, predicting host Superhost status,
                        and estimating available nights over the next
                        90 days.
                    </p>

                    <p>
                        These features help users explore the local Airbnb
                        market and obtain data-driven estimates that can
                        support property evaluation and listing-related
                        decisions.
                    </p>

                </div>


                <div class="overview-image-container">

                    <div class="overview-image-frame">

                        <img
                            src="images/overview.jpg"
                            alt="Fort Worth, Texas skyline"
                        >

                    </div>

                    <p class="overview-image-caption">
                        Fort Worth, Texas, USA
                    </p>

                </div>

            </div>

        </section>


        <!-- C. PURPOSE OF THE SYSTEM -->

        <section class="overview-section">

            <div class="section-heading">

                <h2>Purpose of the System</h2>

                <p>Why this system was developed</p>

            </div>

            <div class="panel">

                <p>
                    Airbnb property owners may find it difficult
                    to determine suitable nightly prices without
                    understanding the pricing patterns and
                    characteristics of comparable listings
                    in their area.
                </p>

                <p>
                    This system addresses this concern by
                    providing an organized way to explore Airbnb
                    listing data, examine pricing relationships,
                    and estimate nightly prices using a trained
                    machine learning regression model.
                </p>

                <p>
                    It also uses a classification model to
                    estimate whether a host is classified as
                    a Superhost based on selected listing and
                    host characteristics.
                </p>

                <p>
                    In addition, the system estimates the number
                    of available nights within the next 90 days
                    using historical calendar availability
                    information and selected property features.
                </p>

                <p>
                    The analytical results and predictions serve
                    as additional information for users when
                    evaluating properties and making
                    listing-related decisions. They are estimates
                    and should not be treated as guaranteed
                    market outcomes.
                </p>

            </div>

        </section>


        <!-- D. SYSTEM OBJECTIVES -->

        <section class="overview-section">

            <div class="section-heading">

                <h2>System Objectives</h2>

                <p>What the system aims to accomplish</p>

            </div>

            <div class="overview-grid">

                <div class="panel objective-card">

                    <div class="overview-number">01</div>

                    <h3>Analyze Airbnb Listings</h3>

                    <p>
                        Organize and examine listing information
                        to understand the characteristics of
                        Airbnb properties in Fort Worth.
                    </p>

                </div>

                <div class="panel objective-card">

                    <div class="overview-number">02</div>

                    <h3>Identify Pricing Patterns</h3>

                    <p>
                        Examine advertised nightly prices and
                        identify relationships between listing
                        characteristics and property prices.
                    </p>

                </div>

                <div class="panel objective-card">

                    <div class="overview-number">03</div>

                    <h3>Predict Nightly Prices</h3>

                    <p>
                        Use a trained machine learning regression
                        model to estimate the advertised nightly
                        price of an Airbnb listing.
                    </p>

                </div>

                <div class="panel objective-card">

                    <div class="overview-number">04</div>

                    <h3>Predict Superhost Status</h3>

                    <p>
                        Use a trained classification model to
                        estimate whether a host is classified
                        as a Superhost or not.
                    </p>

                </div>

                <div class="panel objective-card">

                    <div class="overview-number">05</div>

                    <h3>Estimate Calendar Availability</h3>

                    <p>
                        Estimate the number of available nights
                        for an Airbnb listing over the next
                        90 days using a trained regression model.
                    </p>

                </div>

                <div class="panel objective-card">

                    <div class="overview-number">06</div>

                    <h3>Provide Useful Insights</h3>

                    <p>
                        Present market statistics, analytical
                        findings, and model predictions to support
                        more informed listing-related decisions.
                    </p>

                </div>

            </div>

        </section>


        <!-- E. KEY SYSTEM FEATURES -->

        <section class="overview-section">

            <div class="section-heading">

                <h2>Key System Features</h2>

                <p>Main modules available in the system</p>

            </div>

            <div class="feature-list">

                <div class="panel feature-card">

                    <div class="feature-icon">01</div>

                    <div>
                        <h3>Dashboard</h3>

                        <p>
                            Provides a summary of the Fort Worth
                            Airbnb market through statistics
                            and visualizations, including listing
                            counts, nightly price information,
                            property types, and neighborhood
                            distributions.
                        </p>
                    </div>

                </div>

                <div class="panel feature-card">

                    <div class="feature-icon">02</div>

                    <div>
                        <h3>System Overview</h3>

                        <p>
                            Presents the system's background,
                            purpose, objectives, main features,
                            data scope, and general workflow.
                        </p>
                    </div>

                </div>

                <div class="panel feature-card">

                    <div class="feature-icon">03</div>

                    <div>
                        <h3>Listings</h3>

                        <p>
                            Allows users to browse, search,
                            and filter Airbnb listing records
                            and examine their property
                            characteristics and available
                            information.
                        </p>
                    </div>

                </div>

                <div class="panel feature-card">

                    <div class="feature-icon">04</div>

                    <div>
                        <h3>Prediction Center</h3>

                        <p>
                            Provides access to the system's
                            three machine learning prediction
                            tools for nightly price estimation,
                            Superhost classification, and
                            90-day availability estimation.
                        </p>
                    </div>

                </div>

            </div>

        </section>


        <!-- F. HOW THE SYSTEM WORKS -->

        <section class="overview-section">

            <div class="section-heading">

                <h2>How the System Works</h2>

                <p>
                    General process of preparing data,
                    training models, and generating predictions
                </p>

            </div>

            <div class="panel workflow">

                <div class="workflow-step">

                    <div class="workflow-number">1</div>

                    <div>
                        <h3>Data Collection</h3>

                        <p>
                            Obtain Airbnb listing, calendar,
                            and review information from the
                            Inside Airbnb dataset for
                            Fort Worth, Texas.
                        </p>
                    </div>

                </div>

                <div class="workflow-line"></div>

                <div class="workflow-step">

                    <div class="workflow-number">2</div>

                    <div>
                        <h3>Data Preparation</h3>

                        <p>
                            Clean and organize the available
                            datasets, handle missing values,
                            prepare input features, and
                            construct the classification
                            and regression targets.
                        </p>
                    </div>

                </div>

                <div class="workflow-line"></div>

                <div class="workflow-step">

                    <div class="workflow-number">3</div>

                    <div>
                        <h3>Data Analysis</h3>

                        <p>
                            Examine pricing distributions,
                            property characteristics, host
                            Superhost status, and calendar
                            availability patterns to identify
                            useful information within the data.
                        </p>
                    </div>

                </div>

                <div class="workflow-line"></div>

                <div class="workflow-step">

                    <div class="workflow-number">4</div>

                    <div>
                        <h3>Model Training and Evaluation</h3>

                        <p>
                            Train and compare machine learning
                            algorithms using prepared datasets.
                            Evaluate the models against baseline
                            models and select the best-performing
                            models based on validation results.
                        </p>
                    </div>

                </div>

                <div class="workflow-line"></div>

                <div class="workflow-step">

                    <div class="workflow-number">5</div>

                    <div>
                        <h3>Model Deployment</h3>

                        <p>
                            Save the selected trained models
                            and their required preprocessing
                            information as model artifacts.
                            The web application loads these
                            saved models for prediction without
                            retraining them during normal use.
                        </p>
                    </div>

                </div>

                <div class="workflow-line"></div>

                <div class="workflow-step">

                    <div class="workflow-number">6</div>

                    <div>
                        <h3>Predictions and Results</h3>

                        <p>
                            Accept user-provided property
                            information and generate estimated
                            nightly prices, Superhost
                            classifications, and available
                            nights over the next 90 days.
                            The system also presents market
                            information.
                        </p>
                    </div>

                </div>

            </div>

        </section>


        <!-- G. DATASET SCOPE AND LIMITATIONS -->

        <section class="overview-section">

            <div class="section-heading">

                <h2>Dataset Scope and Limitations</h2>

                <p>
                    Understanding the information used by the system
                </p>

            </div>

            <div class="panel limitation-panel">

                <h3>Data Source</h3>

                <p>
                    The system uses Inside Airbnb data for
                    Fort Worth, Texas, USA. The project includes
                    listings, calendar, and reviews datasets
                    containing property details, room types,
                    locations, host information, calendar
                    records, and guest review information.
                </p>

                <h3>Prediction Targets</h3>

                <p>
                    The classification model uses
                    <b>host_is_superhost</b> to predict whether
                    a host is classified as a Superhost or not.
                    The first regression model uses
                    <b>price</b> to estimate the advertised
                    nightly listing price.
                </p>

                <p>
                    The additional availability regression model
                    uses calendar availability information to
                    estimate the number of available nights
                    during the next 90 days.
                </p>

                <h3>Classification Target Selection</h3>

                <p>
                    The original <b>instant_bookable</b> column
                    was examined but was not used as the
                    classification target because all of its
                    values were missing in the examined
                    Fort Worth listings dataset.
                </p>

                <p>
                    Following the instructor's approval,
                    <b>host_is_superhost</b> was used as the
                    replacement classification target.
                </p>

                <h3>Data Limitations</h3>

                <ul>

                    <li>
                        The dataset represents advertised
                        listing prices, not necessarily the
                        final amount paid by guests.
                    </li>

                    <li>
                        It does not provide verified booking
                        transactions or actual rental revenue.
                    </li>

                    <li>
                        Superhost predictions are estimates
                        based on selected model features and
                        do not guarantee actual host status
                        or future qualification.
                    </li>

                    <li>
                        Price predictions are estimates and
                        should not be treated as guaranteed
                        market prices.
                    </li>

                    <li>
                        Availability predictions are estimates
                        based on the available calendar
                        information and selected listing
                        characteristics.
                    </li>

                    <li>
                        Results depend on the available data,
                        selected input features, and the
                        performance of the trained
                        machine learning models.
                    </li>

                </ul>

            </div>

        </section>


        <!-- PAGE FOOTER -->

        <footer class="overview-footer">

            Fort Worth, Texas Airbnb Pricing and Listing
            Performance Optimization System

            <span>&copy; 2026</span>

        </footer>


    </main>

</div>


<!-- ======================================================
     PAGE LOADER SCRIPT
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
