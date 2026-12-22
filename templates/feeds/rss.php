<?= '<?xml version="1.0" encoding="UTF-8"?>' . "\n" ?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
<channel>
  <title>Job Ikigai · Blog</title>
  <link><?= e(abs_url('/blog', $lang)) ?></link>
  <atom:link href="<?= e(abs_url('/blog/feed.xml', $lang)) ?>" rel="self" type="application/rss+xml"/>
  <description><?= e(t('blog.meta_description')) ?></description>
  <language><?= e($lang) ?></language>
<?php foreach ($items as $a): ?>
  <item>
    <title><?= e($a['title']) ?></title>
    <link><?= e(abs_url('/blog/' . $a['slug'], $lang)) ?></link>
    <guid isPermaLink="true"><?= e(abs_url('/blog/' . $a['slug'], $lang)) ?></guid>
    <pubDate><?= e(gmdate(DATE_RSS, strtotime($a['published_at'] . ' UTC'))) ?></pubDate>
    <description><?= e($a['perex']) ?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
