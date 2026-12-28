# Asyntai – AI Chatbot for Moodle LMS

Add a 24/7 AI chatbot to your Moodle site that answers student questions instantly — login issues, grades, enrollment, assignments, course navigation, deadlines, policies. It answers from your own courses, policies, and documents, so answers are specific to your institution, not generic.

Built for universities, schools, and training organizations using Moodle.


## Why Asyntai for Moodle?

• **Instant answers, 24/7**: Students get help at night, on weekends, during exam periods — no waiting for IT or instructors.

• **Knows your Moodle site**: The AI answers from your courses, policies, FAQs, and uploaded content. Answers are specific to your institution.

• **Reduces support tickets**: Handles repetitive questions (password resets, login, deadlines, enrollment) so your staff can focus on real issues.

• **Works in every language**: Detects each student's language automatically and replies in it.

• **Stays on topic**: Only answers about your courses, policies, and procedures. Won't go off-script on random questions.

• **Fast (1–3s)**: Replies feel like a real conversation, not a slow form.

• **Easy to install**: Activate the plugin, connect to Asyntai, and the chatbot appears on every page automatically. No theme edits, no JavaScript snippets.


## Installation

1. Go to **Site administration → Plugins → Install Plugins**
2. Upload the ZIP file → **Install Plugin from the ZIP File**
3. Go to **Site administration → Plugins → Local plugins → Asyntai**
4. Click **"Get started"** and complete the connection.
5. The chatbot is enabled on all pages automatically.
6. Customize your chatbot at the [Asyntai Dashboard](https://asyntai.com/dashboard#setup).

Don't have an Asyntai account yet? Create one for free at **[Asyntai.com](https://asyntai.com/auth)**.

**Note: Alternatively, if you don't want to use a plugin, you can also get a JavaScript snippet at [Asyntai.com/dashboard](https://asyntai.com/dashboard) and manually insert it into your web pages.**


## Choose the courses

The chatbot shows on all pages by default. To show it only in some courses, for example to try it in one course first, choose **Show the chatbot only in the categories and courses ticked here** on the plugin page, tick the categories or courses and click **Save display settings**. The chatbot then shows on the pages and activities of those courses, and nowhere else on the site.

A ticked category covers all its courses, its subcategories, and the courses you add to it later.


## Quizzes

The chatbot is hidden while a student takes a quiz: on the question pages and on the summary page before they submit. It shows again when the attempt is finished. To show it during quizzes too, untick **Hide the chatbot during quiz attempts** on the plugin page and click **Save display settings**.


## Assignments

To hide the chatbot while a student writes or uploads an assignment, tick **Hide the chatbot during assignment submissions** on the plugin page and click **Save display settings**. The chatbot still shows on the assignment page itself. This is off by default.


## Logged-in users only

To show the chatbot only to people who are logged in, tick **Show the chatbot only to logged-in users** on the plugin page and click **Save display settings**. Visitors who are not logged in and guests then do not see it. This is off by default.


## Site administration pages

The chatbot is hidden on Site administration pages, because only administrators use them. To show it there too, untick **Hide the chatbot on Site administration pages** on the plugin page and click **Save display settings**.


## Teachers and administrators

To hide the chatbot from staff, tick **Hide the chatbot for teachers and administrators** on the plugin page and click **Save display settings**. Site administrators, managers, course creators and teachers then do not see it. Students still see it. This is off by default.


## Course content (optional)

By default the chatbot answers from what you set up in the Asyntai dashboard. You can also let it answer from the material inside your own courses.

1. Go to **Site administration → Plugins → Local plugins → Asyntai**
2. Under **Course content**, tick **Let Asyntai read the ticked courses**
3. Tick the courses you want, and the activity types you want
4. Click **Save content settings**

Nothing is read until you tick a course. You can untick a course at any time and it stops being read.

**What is read:** course names, descriptions, pages, book chapters, lesson content pages, glossary terms written by teachers, labels, activity descriptions, and the names of attached files.

**What is never read:** anything belonging to a student. Grades, submissions, forum posts, quiz answers, glossary entries by students and personal details all stay inside Moodle.

Turning this on switches on Moodle web services and the REST protocol, and creates one token. That token belongs to a service holding a single read-only function, so it cannot reach anything else in Moodle. Disconnecting the plugin deletes the token.

### Sites on a local address

Asyntai cannot read a Moodle on a local address, such as localhost or an address in your own network. On such a site the plugin sends the ticked course material to Asyntai instead. No web services are switched on and no token is created.

1. Click **Save content settings**, then finish the sign-in step in Asyntai
2. Click **Send course material to Asyntai**

After that, the site sends the material again once a week, through a Moodle scheduled task. Click the button to send changes at once. To change how often it runs, open **Site administration > Server > Scheduled tasks** and edit **Send course material to Asyntai**.


## Need help?

Email us at hello@asyntai.com, or try our AI chatbot directly at [Asyntai.com](https://asyntai.com).

![Asyntai AI chatbot 1](https://asyntai.com/static/images/ai-chatbot-for-websites-1.png)
![Asyntai AI chatbot 2](https://asyntai.com/static/images/ai-chatbot-for-websites-2.png)
![Asyntai AI chatbot 3](https://asyntai.com/static/images/ai-chatbot-for-websites-3.png)
![Asyntai AI chatbot 4](https://asyntai.com/static/images/ai-chatbot-for-websites-4.png)
![Asyntai AI chatbot 5](https://asyntai.com/static/images/ai-chatbot-for-websites-5.png)
