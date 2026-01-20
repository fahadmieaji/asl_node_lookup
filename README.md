# AllStarLink Node Lookup

A modern, real-time web application for looking up AllStarLink node information. Built with PHP and vanilla JavaScript, it provides a clean, responsive interface to search for nodes by callsign and view detailed status information.

![AllStarLink Node Lookup Screenshot](https://via.placeholder.com/800x450?text=App+Screenshot)

## Features

*   **Real-time Data:** Fetches live data directly from AllStarLink APIs and databases (AllmonDB, Gennodes, Stats API) with no caching delays.
*   **Comprehensive Details:**
    *   Node Status (Online/Offline/Registered)
    *   IP Address & Port
    *   Frequency & Tone
    *   Uptime & App_rpt Version
    *   Active "Keyed" Status Indicator (TX/RX)
    *   List of Connected Nodes (with callsigns)
    *   Google Maps Integration for coordinates
*   **Modern UI/UX:**
    *   Glassmorphism design with abstract animated background.
    *   Responsive grid layout for desktop and mobile.
    *   Dynamic "terminal-style" loading sequence.
    *   Staggered entry animations for results.
*   **No Page Refresh:** Uses AJAX/Fetch API for a seamless user experience.

## Installation

1.  **Requirements:**
    *   A web server with PHP support (Apache, Nginx, etc.).
    *   PHP 7.4 or higher.
    *   `cURL` extension enabled in PHP (`php.ini`).

2.  **Setup:**
    *   Clone this repository to your web server's document root (e.g., `htdocs` or `www`).
    *   Ensure the files `index.html` and `backend.php` are in the same directory.

    ```bash
    git clone https://github.com/yourusername/asl-node-lookup.git
    cd asl-node-lookup
    ```

3.  **Run:**
    *   Open your browser and navigate to `http://localhost/asl-node-lookup/index.html` (or your specific URL).

## Usage

1.  Enter a valid amateur radio callsign (e.g., `WB6NIL`) in the search bar.
2.  Press **Enter** or click **Search**.
3.  The application will scan the AllStarLink network and display cards for every node associated with that callsign.
    *   **Green Card:** Node is Online or Registered.
    *   **Red Card:** Node is Offline.
    *   **Red Dot:** Indicates the node is currently keyed/transmitting.

## File Structure

*   `index.html`: The frontend user interface, styles (CSS), and client-side logic (JavaScript).
*   `backend.php`: The server-side script that handles API requests, data aggregation, and parsing from multiple AllStarLink sources.

## APIs Used

This application aggregates data from the following public AllStarLink resources:
*   **Node Directory:** `https://allmondb.allstarlink.org/allmondb.php`
*   **Registration List:** `https://snodes.allstarlink.org/gennodes.php`
*   **Node Stats:** `https://stats.allstarlink.org/api/stats/{NODE_ID}`

## Credits

**Developed by S21AF**

## License

This project is open-source and available under the [MIT License](LICENSE).
