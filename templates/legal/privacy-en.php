<?php $mail = '<a href="mailto:ondrej.huk@gmail.com">ondrej.huk@gmail.com</a>'; ?>
<p class="legal-updated">Last updated 18 December 2026</p>
<h2>Who processes your data</h2>
<p>The controller is <strong>Ondřej “Andy” Huk</strong>, a self-employed person, company ID (IČO) 88259081, registered at Bendova 28, 301 00 Plzeň, Czech Republic, who runs czech-this.com and the JOB app at czech-this.com/job. You can reach me any time at <?= $mail ?>.</p>

<h2>What data and why</h2>
<ul>
  <li><strong>Account:</strong> e-mail, name (optional) and password, stored only as a hash nobody can read. Plus the dates of sign-up, last login and acceptance of the terms.</li>
  <li><strong>What you enter:</strong> profile, skills, questionnaire answers, followed companies and jobs, CV material. It is used only so the app can advise you.</li>
  <li><strong>Public profile:</strong> only if you switch it on. Then what you choose (text, photos, videos) is visible. You can hide it at any time.</li>
  <li><strong>Product analytics:</strong> which features are used (e.g. “questionnaire completed”), without e-mail, name or IP address, stored under a pseudonym.</li>
  <li><strong>Security:</strong> counts of login and sign-up attempts, so passwords cannot be guessed. Stored only as hashes and deleted within 24 hours.</li>
</ul>

<h2>Legal basis</h2>
<ul>
  <li>Account and app features: performance of a contract, i.e. the terms of use you accept at sign-up (Art. 6(1)(b) GDPR).</li>
  <li>Security, abuse prevention and anonymous statistics: my legitimate interest in running the service safely and knowing what is used (Art. 6(1)(f) GDPR).</li>
  <li>Public profile and notifications: your consent, which you can withdraw at any time (Art. 6(1)(a) GDPR).</li>
</ul>

<h2>AI features (OpenAI)</h2>
<p>Some features, such as career path suggestions or estimates of how AI affects a job, use OpenAI. They run only when you use them. OpenAI receives only the text needed for the answer (for example a description of your skills), never your e-mail or name. OpenAI is based in the USA; the transfer relies on the EU–US Data Privacy Framework and standard contractual clauses, and under its terms OpenAI does not use data sent through its API to train models. AI answers are indicative only.</p>
<p><strong>CV import:</strong> when you upload a CV, I send its content to OpenAI to pick out skills, languages and interests. A CV may contain data I otherwise never send to AI (such as your name or contact details), so I recommend removing them before uploading. I do not keep the file; it is deleted right after reading, and I ask OpenAI not to store the response. Only what you confirm is saved to your profile. Under its terms OpenAI may briefly retain API data for abuse monitoring (usually up to 30 days).</p>
<p><strong>Own-project ideas:</strong> when you ask for ideas in Career paths, I send OpenAI only your skills, interests, country and values (no name or e-mail). The suggestions are stored with your account. Questionnaire results and your goal plan are stored only on my server and are used for recommendations.</p>

<h2>Job search and notifications</h2>
<p><strong>Search:</strong> when you search for jobs, I send the search term, country and place to public job services (Bundesagentur für Arbeit, Arbeitnow, Remotive, Adzuna, Jooble). I never send them your e-mail, name or profile. The fit with your profile is calculated only on my server. Found offers are cached for at most 60 days; they are public job ads, not your data. For companies you watch, I download the public list of open positions from their careers page.</p>
<p><strong>Notifications:</strong> watched searches, companies and tracker reminders create notifications in the app (deleted after 120 days). If you turn on browser notifications, I store the address your browser created for your device (Google, Apple, Mozilla or Microsoft) and the encryption keys; the content is encrypted and delivered by your browser's push service. You can turn off notifications and the e-mail summary in App → Notifications, and browser notifications at any time in your browser settings.</p>

<h2>How long I keep it</h2>
<p>Account data and what you enter are kept while you use the account. When you close it, I delete them within 30 days; backups may keep them for up to another 30 days. Links for e-mail verification and password reset are short-lived and expire once used.</p>

<h2>Who receives it</h2>
<p>The app and e-mail run on <strong>Webglobe hosting</strong> (a Czech provider) which stores data in the EU as a processor. For AI features, OpenAI is a processor (see above). I do not share or sell your data to anyone else and do not use it for advertising.</p>

<h2>Cookies</h2>
<p>The app uses a single <strong>essential cookie</strong> (<code>job_sid</code>). It is created only when you open a form or sign in, keeps you signed in and protects forms against forgery. It ends when you close the browser or sign out. There are no advertising or tracking cookies, so there is no cookie banner.</p>

<h2>Visit statistics</h2>
<p>I measure visits with my own tool on my own server, without cookies or third parties. It records the page viewed, where you came from (e.g. a search engine or link), device type, browser and system, browser language, country and how long the page was on screen. Your IP address is not stored: the country is looked up at the moment of the visit and the address is discarded. A visitor is recognised only within one day, by a fingerprint that changes daily, so visits on different days cannot be linked. Detailed records are deleted after 13 months; only daily totals remain. The data is not shared with anyone.</p>

<h2>Your rights</h2>
<p>You have the right to access, correct or erase your data, restrict processing, object and to data portability, and you can withdraw consent at any time. Just write to <?= $mail ?>. If you feel your data is mishandled, you can contact the Czech <a href="https://uoou.gov.cz" rel="noopener">Office for Personal Data Protection</a>.</p>
