Anime embed API documentation
Endpoints, URL options, events and commands for the AnimeEmbed player.

https://animeembed.com/#documentation

GET
Basic embed
AniList episode endpoint

https://animeembed.com/embed/ani/{ANILIST_ID}/{EPISODE}

Load an episode using its AniList ID. No API key or website registration required.

GET
Configured embed
Playback and appearance options in the URL

https://animeembed.com/embed/ani/{ANILIST_ID}/{EPISODE}?track={sub|dub}&autoPlay={0|1}&start={SECONDS}

Set audio, autoplay, a start time and how the player looks. See the Options tab for everything.

Examples

<iframe
  src="https://animeembed.com/embed/ani/21/1?track=sub&amp;autoPlay=0&amp;muted=0&amp;autoSkip=1&amp;autoNext=0&amp;start=0&amp;accent=2b00ff&amp;title=Title&amp;captionBg=1"
  title="Anime player"
  style="width:100%;aspect-ratio:16/9;border:0"
  allow="autoplay; fullscreen; picture-in-picture"
  allowfullscreen>
</iframe>

<iframe
  src="https://animeembed.com/embed/ani/21/1?track=dub&amp;autoPlay=0&amp;muted=0&amp;autoSkip=1&amp;autoNext=0&amp;start=0&amp;accent=2b00ff&amp;title=Title&amp;captionBg=1"
  title="Anime player"
  style="width:100%;aspect-ratio:16/9;border:0"
  allow="autoplay; fullscreen; picture-in-picture"
  allowfullscreen>
</iframe>

Options

Option Default Description
Playback
track sub sub or dub; language is an alias. Availability varies.
autoPlay 0 Attempt autoplay. autoplay is an alias; browser policy applies.
start 0 Initial seconds, 0–604800. Positive values override saved resume.
muted 0 Start without sound.
volume 100 Default volume, 0–100. A viewer’s own choice is remembered.
speed 1 Default speed: 0.5, 0.75, 1, 1.25, 1.5, 1.75 or 2.
autoSkip 1 Use source-provided intro/outro timing when available.
autoNext 0 Cancellable next-episode countdown; next-episode availability is not guaranteed.
server 1 Select Server 1 or Server 2.
Appearance
accent 9b87ff Accent color, six hex digits without #.
title — Text shown at the top of the player, up to 100 characters.
logo — Your logo image, an https URL (URL-encode it).
logoPos tr Logo corner: tl, tr, bl or br.
hide — Comma-separated controls to hide: seek10, volume, time, next, captions, settings, pip, fullscreen, server, audio, quality, speed, title.
Subtitles
captions en English when available, or off.
captionSize m s, m, l or xl.
captionColor ffffff Subtitle text color, six hex digits without #.
captionBg 0 1 draws a dark box behind subtitles instead of an outline.

Events
Listen to the player
Versioned messages use the animeembed channel. Always check the sending window and origin.

const frame = document.querySelector('iframe');
window.addEventListener('message', event => {
if (event.source !== frame.contentWindow) return;
if (event.origin !== new URL(frame.src).origin) return;
const message = event.data;
if (!message || message.channel !== 'animeembed' || message.version !== 1) return;
console.log(message.event, message.data);
});
Events: ready, play, pause, buffering, progress, ended, error, commandresult. Do not treat receiving a message as permission to trust arbitrary URLs.

Events and commands
const frame = document.querySelector('iframe');
window.addEventListener('message', event => {
if (event.source !== frame.contentWindow) return;
if (event.origin !== new URL(frame.src).origin) return;
const message = event.data;
if (!message || message.channel !== 'animeembed' || message.version !== 1) return;
console.log(message.event, message.data);
});

PostMessage
Control playback
Play, pause, seek, setVolume and setMuted through the included SDK. Commands cannot bypass browser autoplay restrictions.

<script src="https://animeembed.com/assets/sdk.js"></script>
<script>
const player = AnimeEmbed.connect(document.querySelector('iframe'));
player.on(message => {
  if (message.event === 'ended') console.log('Episode finished');
});
// After ready, or from your own Play button:
// player.command('play').catch(console.error);
// player.command('seek', { time: 120 }).catch(console.error);
// player.destroy() when removing the iframe.
</script>
