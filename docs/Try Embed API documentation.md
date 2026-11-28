Integrate in Seconds
Use AniList or MyAnimeList IDs. AniList: /embed/anime/{id}/{episode}/sub · MAL: /embed/anime/mal/{id}/{episode}/sub

index.html
Copy Code

<iframe
  src="https://tryembed.us.cc/embed/anime/172463/1/sub"
  frameborder="0"
  allowfullscreen>
</iframe>
/sub or /dub
Force the player to initialize with specific audio formats instantly via URL paths.

?autoplay=true
Forces video autoplay on load. Suppresses the UI toggle in player settings.

?autoSkip=true
Automatically bypasses intro sequences. Suppresses the UI toggle in player settings.

?autoNext=false
Disable automatic navigation to the next episode. Suppresses the UI toggle.

?lang-type=false
Hides the SUB/DUB track selector entirely, forcing users to use the track initialized via the URL.

?startAt=120
Begin playback at a specific timestamp in seconds. Great for custom watch histories.

?skin=silicon
JW Player is the default when skin is omitted. Choose silicon, classic, jw, transparent, or cinema. Use skin=silicon for the original TryEmbed design. Works with AniList and MAL embeds.

?opensubs=
Load external subtitles easily via comma separation. Format: url|Lang,url2|Lang2.

PostMessage API
Take absolute control of the embedded iframe from your parent React, Vue, or Vanilla app using our secure messaging bridge.

Command Payload Structure Action Description
play / pause { "command": "play" } Toggles video playback state explicitly.
seek { "command": "seek", "time": 150 } Jumps to exact timestamp (in seconds).
volume { "command": "volume", "level": 0.8 } Adjusts audio volume between 0.0 and 1.0.
Aggressive State Broadcast (Every 100ms)
The player aggressively posts its current state every 100ms to the parent window.

{
"type": "PLAYER_EVENT",
"data": {
"event": "timeupdate", // Can also be pause, play, seeked, etc.
"currentTime": 553.938306,
"duration": 1372.051999999999,
"paused": true,
"muted": false,
"volume": 1,
"playbackRate": 1
}
}
Event Listener Example
window.addEventListener('message', ({ data }) => {
if (data.type === 'PLAYER_EVENT') {
console.log("Action:", data.data.event);
console.log("Current Time:", data.data.currentTime);
}
});
