<?php
/**
 * Shared markup of the FAQ pages (faq.php, faq_entry.php) and the question box
 * of support.php, after archived_steampowered/2003/v2/FAQ_question.html and
 * Support.html.
 */

/** The two headings every FAQ page starts with. */
function cms_faq_heading(): string
{
    return "<h1>FREQUENTLY ASKED QUESTIONS</h1>\n"
        . '<h2>QUESTIONS, <em>ANSWERS, TROUBLESHOOTING...</em></h2>'
        . '<img src="./images/Graphic_box.jpg" height="6" width="24" alt=""><br>' . "\n<br>\n";
}

/** Category name as shown: stored names may carry a trailing digit ("BUSINESS QUESTIONS1"). */
function cms_faq_category_label(string $name): string
{
    return rtrim(strtoupper(trim($name)), '0123456789');
}

/** Link to an answer; $support marks a visitor who came from the support page. */
function cms_faq_url(array $faq, bool $support = false): string
{
    return 'index.php?area=faq&amp;id=' . $faq['catid1'] . ',' . $faq['catid2'] . ','
        . $faq['faqid1'] . ',' . $faq['faqid2'] . ($support ? '&amp;support=yes' : '');
}

/** True when the visitor came from the support page (&support=yes). */
function cms_faq_from_support(): bool
{
    return ($_GET['support'] ?? '') === 'yes';
}

/** "March 8, 2005, 3:34 pm", or '' when the answer was never modified. */
function cms_faq_modified(array $faq): string
{
    $time = empty($faq['modified']) ? false : strtotime((string)$faq['modified']);
    return $time ? date('F j, Y, g:i a', $time) : '';
}

/**
 * Date under a question in the support box. The archived box shows the date of
 * the current answer; a never modified one was written when it was created,
 * which is what the first half of its id is ("created" in cms_get_support_page()).
 */
function cms_faq_date(array $faq): string
{
    return cms_faq_modified($faq) ?: cms_faq_modified(['modified' => $faq['created'] ?? null]);
}

/** Adds faq_content.modified to installs from before the column existed. */
function cms_faq_ensure_modified_column(PDO $db): void
{
    if (!$db->query("SHOW COLUMNS FROM faq_content LIKE 'modified'")->fetch()) {
        $db->exec('ALTER TABLE faq_content ADD COLUMN modified DATETIME NULL');
    }
}

/**
 * Saves an answer from the admin pages. "modified on" follows a real change of
 * the question or answer, not a move to another category or a plain re-save.
 */
function cms_faq_update(PDO $db, int $faqid1, int $faqid2, array $cat, string $title, string $body): void
{
    $stmt = $db->prepare('SELECT title,body FROM faq_content WHERE faqid1=? AND faqid2=?');
    $stmt->execute([$faqid1, $faqid2]);
    $old = $stmt->fetch(PDO::FETCH_ASSOC);
    // The editor sends CRLF line ends whatever it was given.
    $same = $old && $old['title'] === $title
        && str_replace("\r", '', trim($old['body'])) === str_replace("\r", '', trim($body));
    $db->prepare('UPDATE faq_content SET catid1=?,catid2=?,title=?,body=?' . ($same ? '' : ',modified=NOW()') . ' WHERE faqid1=? AND faqid2=?')
        ->execute([$cat[0], $cat[1], $title, $body, $faqid1, $faqid2]);
}
