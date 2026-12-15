# Los 350 — We’re watching

I’ve said it before, and I’ll say it again. If you have some AI tokens to spare, spend a few on something that helps someone else.

Today I’m launching a test version of **Los 350**, a project that follows the 350 members of Spain’s Congress. I used my own tokens to build it, and I’ll keep paying for the tokens its agents use every day. They’ll run automatically, even on days when I’m doing something else. I think making it easier for people to hold their representatives to account is a small, practical thing I can do for Spain.

I’m tired of bad policies and corruption. I’m also tired of digging through news archives, parliamentary records and official gazettes to answer a simple question about someone I voted for. What did they promise? How did they vote? What actually happened?

With Los 350, you can look up a representative and a subject, see how they voted and follow the link to the original record. Sometimes the wording of the vote makes all the difference. When Congress debated the proposed 37.5-hour working week, a *yes* in one of the votes meant sending the bill back to the government. That’s the sort of detail I want anyone to be able to check for themselves.

Every morning at 3 a.m., the agents will look for the most relevant national political stories, check claims against original articles and public documents, and prepare a briefing. At noon, they’ll check what’s changed and go through the day’s *Boletín Oficial del Estado*, Spain’s official gazette. Each briefing will include links so you can read the original sources and draw your own conclusions.

The public site reads from a database of votes, declarations and published stories. Searches run directly against that database. At home, a Raspberry Pi that was already running Home Assistant picks up the research jobs, calls the AI models and sends the results back over a secure connection. I can switch off my Mac and the scheduled work carries on. If an overnight run is delayed, readers can still search the archive and see when the site was last updated.

**Los 350 will be in testing for eight days, from 15 to 23 December.** That gives me time to see what the searches miss, which links break and where the summaries need more context. On 23 December, the new Congress is due to meet for its first session. From that day, we’ll be watching all 350 deputies, whichever party they belong to. That includes the ones I voted for. [Official notice](https://www.boe.es/buscar/doc.php?id=BOE-A-2026-20742)

I’ll release Los 350 as open source once it’s ready. If you think I’ve misread a vote, missed a source or held two parties to different standards, I want you to be able to see how the project works and propose a change. You don’t need to know how to code to point out that a document says something different from what I’ve published. The repository is private during testing. [Los 350 on GitHub](https://github.com/AllTerrainDeveloper/los-350)

We all share some responsibility for improving the places we live in. AI makes it easier for one person to tackle a small problem that affects a lot of people. If you have tokens left over this month, think of something people around you waste time trying to find, understand or verify. See if you can make it a little easier for them. That’s what I’m trying to do with Los 350.
