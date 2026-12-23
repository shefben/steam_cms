import os
from bs4 import BeautifulSoup
from datetime import datetime

def extract_news_entries(html_content):
    soup = BeautifulSoup(html_content, 'html.parser')
    news_entries = []

    date_tags = soup.find_all(['span', 'div'], {'class': 'post_date'})
    for date_tag in date_tags:
        date_text = date_tag.get_text().strip()
        title = date_tag.find_next('strong', {'class': 'post_title'}).get_text(strip=True) if date_tag.find_next('strong', {'class': 'post_title'}) else "Update"
        news_content = date_tag.find_next('div', {'class': 'post_content'})
        if news_content:
            news_entries.append((date_text, title, str(news_content)))

    return news_entries

def generate_sql_inserts(news_entries, existing_entries):
    sql_statements = []
    for date_text, title, content in news_entries:
        date_obj = datetime.strptime(date_text.split(' -')[0], '%B %d, %Y').date()
        if (date_obj, title) not in existing_entries:
            sql_statement = "INSERT INTO platform_update_news (date, title, content) VALUES ('{date}', '{title}', '{content}');".format(
                date=date_obj,
                title=title.replace("'", "''"),
                content=content.replace("'", "''")
            )
            sql_statements.append(sql_statement)
            existing_entries.add((date_obj, title))
    return sql_statements

def process_html_files(directory, output_file):
    existing_entries = set()
    sql_statements = []

    for filename in os.listdir(directory):
        if filename.endswith(".html"):
            file_path = os.path.join(directory, filename)
            with open(file_path, 'r', encoding='utf-8') as file:
                content = file.read()
                news_entries = extract_news_entries(content)
                sql_statements.extend(generate_sql_inserts(news_entries, existing_entries))

    with open(output_file, 'w', encoding='utf-8') as file:
        file.write("\n".join(sql_statements))

    print(f"SQL statements saved to {output_file}")

if __name__ == "__main__":
    directory = './'  # Directory containing HTML files
    output_file = './platform_update_news_inserts.sql'
    process_html_files(directory, output_file)
