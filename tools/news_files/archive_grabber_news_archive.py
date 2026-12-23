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

def fetch_and_save_entry(url, timestamp, filename, failed_log):
    snapshot_url = f"http://web.archive.org/web/{timestamp}/{url}"
    response = requests.get(snapshot_url)
    if response.status_code != 200:
        print(f"Failed to retrieve the page for timestamp {timestamp}. Status code: {response.status_code}")
        with open(failed_log, 'a') as log_file:
            log_file.write(f"{timestamp}\n")
        return False

    # Parse the HTML content
    soup = BeautifulSoup(response.content, 'html.parser')

    # Remove the Wayback Machine toolbar
    for element in soup.find_all(['div', 'script', 'link'], {'id': re.compile(r'^wm-|^wmtb-|^wm-|^WMTB-')}):
        element.decompose()

    # Write the cleaned HTML to a file
    with open(filename, 'w', encoding='utf-8') as file:
        file.write(soup.prettify())

    print(f"Saved {filename}")
    return True

def main():
    base_url = "http://www.steampowered.com/index.php?area=news&archive=yes&id="
    failed_log = "failed_entries.txt"
    id_start = 1  # Starting ID value

    while True:
        filename = f"news{id_start}.html"
        
        # Check if the file already exists
        if os.path.exists(filename):
            print(f"File {filename} already exists. Skipping ID {id_start}.")
            id_start += 1
            continue
        
        url = f"{base_url}{id_start}"
        timestamps = get_wayback_snapshots(url)
        
        if not timestamps:
            print(f"No snapshots found for ID {id_start}. Skipping.")
            id_start += 1
            continue

        for timestamp in timestamps:
            try:
                if fetch_and_save_entry(url, timestamp, filename, failed_log):
                    break  # Only save the first valid capture for this ID
                # Sleep to avoid getting blocked
                time.sleep(8)
            except requests.exceptions.RequestException as e:
                print(f"An error occurred: {e}")
                with open(failed_log, 'a') as log_file:
                    log_file.write(f"{timestamp}\n")
                print("Pausing for 30 seconds before retrying...")
                time.sleep(30)  # Pause before retrying

        id_start += 1
        time.sleep(8)

if __name__ == "__main__":
    main()
