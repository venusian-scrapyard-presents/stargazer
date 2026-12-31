# Contributing to Stargazer

Pull requests are welcome here. So are bug reports, questions and ideas. You do not need to ask before you start on something small, and it does not have to be perfect when you open it.

## AI is welcome. You open the pull request.

Use AI to find a bug, to fix it, and to explain it in the pull request. That is encouraged: a clear explanation of what was wrong and why the fix works makes a change much easier to review.

What we ask is that a person submits it.

- **Open the pull request yourself, from your own account.** Pull requests submitted by Copilot, Claude, Codex or any other agent are not accepted.
- **Start it with a few words of your own.** Say what you ran into, why you wanted it fixed, or how you tried it. Two or three plain sentences are enough. They do not need to be polished, and they should not be generated.
- **Then let the AI explain, if you used one.** Its write-up of the bug and the fix goes under your words.
- **Know what you are sending.** Read the change and run it, so that you can answer a question about it.

The words at the top are how we know somebody cares about the change. Without them, a good fix looks like a low-effort one.

### What that looks like

> I was going through old storms in Space Weather, and the app froze whenever I picked a range with nothing in it. It bugged me enough to track it down. I used Claude to find the cause, and I've been running the fix for two days on Ubuntu with GTK.
>
> **What was wrong**
>
> *The explanation of the bug. AI can write this part.*
>
> **What changed**
>
> *What the fix does, and why it works. AI can write this part too.*
>
> **How it was tested**
>
> *The tests you ran, and what you tried in the app.*

## Reporting a bug

[Open an issue](https://github.com/venusian-scrapyard-presents/stargazer/issues) with:

- what you did, what you expected, and what happened instead
- your system, and whether you are on AppKit, GTK or Qt
- the version of Stargazer, and of PHP if you run it from source
- a screenshot, if it is something you can see
- the end of `storage/logs/venusian.log`, if you run it from source

Take your NASA API key out of anything you paste.

## Making a change

1. Fork the repository, and branch from the version you are changing, such as `0.12.x`.
2. Set the app up as the [README](README.md#run-it-from-source) describes.
3. Make the change. One fix or one feature to a pull request is easiest to review.
4. Run the tests with `composer test`.
5. Open the pull request against the branch you started from.

### Things to know about the code

- **Never hold up the window.** It redraws from the same loop your code runs on, so anything slow goes to the event loop or a worker. `app/Worlds/Observatory.php` shows how.
- **One app, several toolkits.** Pages and components in `resources/` are shared by AppKit, GTK and Qt. What differs between them belongs in `config/toolkits/`. If you change how something looks, add a screenshot, and say which toolkit you tried it on. You are not expected to have all three.
- **Tests give the same answer every time.** They do not wait on a clock, ask the network, or open a window. A fix for a bug should come with a test that fails without it, where that is possible.

## License

Stargazer is under the [GNU General Public License, version 3](LICENSE), with the added permission in [LICENSE-EXCEPTION](LICENSE-EXCEPTION). What you contribute is released under the same terms.
