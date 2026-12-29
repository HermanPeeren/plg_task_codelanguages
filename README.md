# Code Languages

A Joomla 6.1+ task plugin that sets the language of the code blocks in articles:
`<pre><code>` becomes `<pre class="language-php"><code>`. A syntax highlighter such as Prism
then knows how to colour them, and TinyMCE's *Insert/Edit code sample* can edit them.

Written for guide.joomla.org, whose articles are translated with Translator Feedback, and usable on
any site with code in its articles.

## What it does

The plugin adds the task type **Articles - Set the languages of code blocks** to
**System > Scheduled Tasks**.

- It recognizes Bash, PHP, HTML/XML, CSS, JavaScript, JSON, SQL, INI, YAML, PowerShell, Apache and
  Nginx. Everything else is marked as plain text (`language-none`).
- A block that already has a language stays as it is. So the task can be run again at any time, for
  instance after importing articles.
- Translations get the languages of the original, block by block. A translation with another number
  of blocks than its original is left alone and reported.
- Each article is saved through Joomla's own article model, with a new version in its history.
- Translator Feedback does not have the articles translated again because of this.

A block with a link or other formatting in it is left alone, because highlighting would remove that.
Articles that are open in an editor or in the trash are skipped. So is an original that is not published
while its translations are, because Translator Feedback would unpublish these when it is saved.

## Installing

Download the zip of the latest [release](https://github.com/HermanPeeren/plg_task_codelanguages/releases)
and install it in **System > Install > Extensions**. From version 0.1.1 on, updates come through
Joomla's update system; 0.1.0 has no update server, so install the newer zip over it once.

## Using it

1. Create the task and leave **Dry Run** on. Run it. It changes nothing, but writes
   `code-languages.csv` to the log folder: each block without a language, with a suggestion and the
   reason for it.
2. Is a suggestion wrong? Put the block's number and the right language in **Corrections**, one per
   line: `13.2 = sql`. Use `none` for plain text, `skip` to leave the block as it is.
3. Make a backup, switch **Dry Run** off and run the task again.

A run takes about 20 seconds (**Time Budget**). When work is left, the scheduler goes on with it at
its next turn. With the Run button in the list of tasks, start it again until the log says "All done";
Joomla only writes a log for that button when *Individual Task Logs* is on (tab *Advanced*).

## Development

See [docs/development.md](docs/development.md).

## License

GNU General Public License version 3 or later.
