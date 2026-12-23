import requests
from bs4 import BeautifulSoup
import re
from datetime import datetime
import time
import os

WAYBACK_API_URL = "http://web.archive.org/cdx/search/cdx"

def get_wayback_snapshots(url):
    params = {
        'url': url,
        'output': 'json',
        'fl': 'timestamp',
        'collapse': 'timestamp:8'
    }
    response = requests.get(WAYBACK_API_URL, params=params)
    if response.status_code != 200:
        print(f"Failed to retrieve snapshots. Status code: {response.status_code}")
        return []

    snapshots = response.json()
    return [snapshot[0] for snapshot in snapshots[1:]]  # Skip header row

def fetch_and_save_entry(url, timestamp, failed_log):
    snapshot_url = f"http://web.archive.org/web/{timestamp}/{url}"
    response = requests.get(snapshot_url)
    if response.status_code != 200:
        print(f"Failed to retrieve the page for timestamp {timestamp}. Status code: {response.status_code}")
        with open(failed_log, 'a') as log_file:
            log_file.write(f"{timestamp}\n")
        return

    # Parse the HTML content
    soup = BeautifulSoup(response.content, 'html.parser')

    # Remove the Wayback Machine toolbar
    for element in soup.find_all(['div', 'script', 'link'], {'id': re.compile(r'^wm-|^wmtb-|^wm-|^WMTB-')}):
        element.decompose()

    # Get current date and time for the filename
    date_str = datetime.strptime(timestamp, '%Y%m%d%H%M%S').strftime("%m_%d_%Y_%H_%M_%S")
    filename = f"platform_update_{date_str}.html"

    # Write the cleaned HTML to a file
    with open(filename, 'w', encoding='utf-8') as file:
        file.write(soup.prettify())

    print(f"Saved {filename}")

def main():
    url = "http://www.steampowered.com:80/platform/update_history/index.php?skin=4&id=0"
    timestamps = get_wayback_snapshots(url)
    failed_log = "failed_entries.txt"

    if not timestamps:
        print("No snapshots found.")
        return

    for timestamp in timestamps:
        date_str = datetime.strptime(timestamp, '%Y%m%d%H%M%S').strftime("%m_%d_%Y_%H_%M_%S")
        filename = f"platform_update_{date_str}.html"

        # Check if file already exists
        if os.path.exists(filename):
            print(f"File {filename} already exists. Skipping.")
            continue

        try:
            fetch_and_save_entry(url, timestamp, failed_log)

            # Sleep to avoid getting blocked
            time.sleep(8)

        except requests.exceptions.RequestException as e:
            print(f"An error occurred: {e}")
            with open(failed_log, 'a') as log_file:
                log_file.write(f"{timestamp}\n")
            print("Pausing for 30 seconds before retrying...")
            time.sleep(30)  # Pause for 5 seconds before retrying

if __name__ == "__main__":
    main()
