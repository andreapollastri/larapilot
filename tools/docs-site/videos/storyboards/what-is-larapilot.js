/* What is Larapilot? From "build me a waitlist" to a story, a proof and a release you approved. */
const S = (n) => '/docs/img/dashboard/' + n + '.webp';
boot({
  scenes: [
    { d: 5.2, draw(t) {
      brandMark(640, 230, 2.2, { p: P(t, .2, 1.0, E.lin) });
      heading('Meet Larapilot.', 640, 420, t, .9, { size: 90 });
      text('AI writes the code. Larapilot keeps it on spec.', 640, 492, { font: F.hand(44), align: 'center', c: C.ink2, p: P(t, 1.8, 3.0, E.lin) });
    } },
    { d: 8.0, draw(t) {
      person(180, 260, 1.0, { p: P(t, .1, .6), laptop: true, hair: 'short', shirt: C.lime, mood: t > 4.4 ? 'worried' : 'happy' });
      bubble(240, 80, 330, 80, { p: P(t, .6, 1.0), tail: [220, 200], text: '“add a waitlist”', size: 34 });
      robot(620, 320, .9, { p: P(t, 1.3, 1.8), talk: t > 1.9 && t < 4.4 });
      for (let i = 0; i < 9; i++) doc(780 + (i % 5) * 92, 120 + Math.floor(i / 5) * 160 + (i % 2) * 18, 78, 110, { p: P(t, 1.9 + i * .18, 2.2 + i * .18), lines: 3 });
      text('done? right? tested? which branch?', 1000, 480, { font: F.hand(34), align: 'center', c: C.red, p: P(t, 4.2, 5.0, E.lin) });
      caption('Agents are fast. A prompt is not a process.', t, .9, 8.0, { hl: 'A prompt is not a process.' });
    } },
    { d: 8.6, draw(t) {
      const map = screen(50, 70, 740, 490, { p: P(t, .1, .5), img: S('spec'), url: 'fernway.test/larapilot/US-006', focus: [.45, .3, 1.5], k: P(t, .8, 1.9) });
      if (t > 2.2) { const [x, y] = map(.47, .27); ring(x, y, 300, 30, { p: P(t, 2.2, 2.9), c: C.limeInk }); }
      note(850, 120, 370, 110, ['a TL;DR your client', 'actually reads'], { p: P(t, 2.6, 3.1), rot: .03 });
      note(860, 280, 350, 110, ['screens, rules,', 'numbered criteria'], { p: P(t, 3.6, 4.1), rot: -.03, fill: C.limeSoft });
      note(850, 430, 370, 100, ['questions first, plan after'], { p: P(t, 4.6, 5.1), rot: .02, fill: C.cyanSoft });
      caption('First, a story everyone reads the same way: client, PM and agent.', t, .9, 8.6, { hl: 'the same way', size: 30 });
    } },
    { d: 8.4, draw(t) {
      const map = screen(50, 70, 740, 490, { p: P(t, .1, .5), img: S('spec-verify'), url: 'fernway.test/larapilot/US-006', focus: [.6, .3, 1.45], k: P(t, .8, 1.9) });
      if (t > 2.2) { const [x, y] = map(.93, .33); ring(x, y, 46, 120, { p: P(t, 2.2, 2.9), c: C.limeInk }); }
      terminal(820, 150, 440, 200, { p: P(t, 2.6, 3.0), size: 15, title: 'tests', chars: typed(t, 3.1, 30) + (t > 4.4 ? 300 : 0), lines: [{ c: 'php artisan larapilot:verify US-006', p: '$' }, { o: 'AC-1 … AC-4 proven by tests', ok: 1 }, { o: 'AC-5 proven by evidence', ok: 1 }] });
      text('a story reaches review', 1035, 420, { font: F.hand(32), align: 'center', p: P(t, 4.6, 5.3, E.lin) });
      text('only when every criterion is green', 1035, 460, { font: F.hand(32), align: 'center', c: C.ink2, p: P(t, 5.0, 5.7, E.lin) });
      caption('Each test names the criterion it proves. Done means proven.', t, .9, 8.4, { hl: 'Done means proven.' });
    } },
    { d: 8.0, draw(t) {
      const map = screen(50, 70, 740, 490, { p: P(t, .1, .5), img: S('board'), url: 'fernway.test/larapilot', focus: [.55, .68, 1.3], k: P(t, .8, 1.9) });
      ['TODO', 'PLANNED', 'IN PROGRESS', 'REVIEW', 'DONE'].forEach((l, i) => chip(1030, 140 + i * 66, l, { p: P(t, 2.0 + i * .3, 2.4 + i * .3), align: 'center', size: 20, font: F.mono(19, 700), fill: i === 4 ? C.limeSoft : C.card }));
      text('one branch per story', 1030, 500, { font: F.hand(32), align: 'center', p: P(t, 3.8, 4.5, E.lin) });
      caption('A board, a roadmap, a forecast — drawn from files in your repository.', t, .9, 8.0, { hl: 'files in your repository.', size: 30 });
    } },
    { d: 8.6, draw(t) {
      bricks(560, 110, 160, 420, { p: P(t, .2, .8), doors: [{ y: 250, h: 130, label: t > 5.6 ? 'ship' : '', closed: t < 5.6 }] });
      const g = [['Checkpoint', 'the security audit'], ['Hackly', 'scanner findings'], ['SBOM', 'CVEs in dependencies'], ['Boogle', 'errors in production']];
      g.forEach(([l, sub], i) => { const x = i < 2 ? 300 : 980, y = 200 + (i % 2) * 170; chip(x, y, l, { p: P(t, 1.0 + i * .4, 1.4 + i * .4), align: 'center', size: 26, fill: C.card }); text(sub, x, y + 50, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, 1.2 + i * .4, 1.8 + i * .4, E.lin) }); arrow(i < 2 ? x + 110 : x - 110, y, i < 2 ? 545 : 735, 320, { p: P(t, 1.4 + i * .4, 1.9 + i * .4), bend: i % 2 ? .15 : -.15, dash: [8, 8] }); });
      check(640, 320, 1.2, { p: P(t, 5.6, 6.0) });
      caption('Before a release, a ship gate reads every check — and asks you.', t, .9, 8.6, { hl: 'asks you.' });
    } },
    { d: 6.8, draw(t) {
      const cols = [['every step a file', () => folder(170, 170, 160, 130, { p: P(t, .2, .7), label: '.larapilot/' }), 'reviewed in the pull request'], ['any agent', () => robot(640, 250, .8, { p: P(t, .6, 1.1) }), 'skills, Artisan commands, MCP'], ['you approve', () => stamp(1030, 250, 'APPROVED', { p: P(t, 1.0, 1.5), size: 30 }), 'nothing ships without you']];
      cols.forEach(([h, draw, sub], i) => { draw(); text(h, 250 + i * 390, 420, { font: F.title(32, 800), align: 'center', p: P(t, .5 + i * .4, 1.0 + i * .4) }); text(sub, 250 + i * 390, 465, { font: F.hand(30), align: 'center', c: C.ink2, p: P(t, .9 + i * .4, 1.6 + i * .4, E.lin) }); });
      caption('The agent proposes. You approve what ships.', t, .9, 6.8, { hl: 'You approve what ships.' });
    } },
    { d: 5.6, draw(t) { endCard(t, 'Give your agent a process.', 'an open-source Laravel package · everything in your repository', { size: 56, ul: 'a process.' }); } },
  ],
}, [S('spec'), S('spec-verify'), S('board')]);
