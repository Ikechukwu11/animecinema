Aniembed API documentation

Writing

# AniEmbed API Documentation

**Base URL:** `https://aniembed.se`

## 1\. Embed Endpoint

http

```http
GET https://aniembed.se/e/{ANILIST_ID}/{EPISODE}
```

### Path Parameters

| Parameter    | Type    | Description      |
| ------------ | ------- | ---------------- |
| `ANILIST_ID` | Integer | AniList anime ID |
| `EPISODE`    | Integer | Episode number   |

## 2\. Options

| Parameter  | Values        | Description                                          |
| ---------- | ------------- | ---------------------------------------------------- |
| `lang`     | `sub` / `dub` | Preferred audio and server group. Defaults to `sub`. |
| `autoplay` | `1` / `0`     | Override the viewer's autoplay preference.           |
| `t`        | Seconds       | Start at an explicit timestamp.                      |
| `hasPrev`  | `1` / `0`     | Show the previous-episode control.                   |
| `hasNext`  | `1` / `0`     | Show the next-episode control.                       |

### Examples

text

```text
https://aniembed.se/e/151807/1?lang=sub
https://aniembed.se/e/151807/1?lang=dub&autoplay=1
https://aniembed.se/e/151807/1?t=120
https://aniembed.se/e/151807/1?hasPrev=1&hasNext=1
```

## 3\. Events

The player communicates with the parent window using `window.postMessage`.

| Event            | Description                                        |
| ---------------- | -------------------------------------------------- |
| `ready`          | Media is loaded and ready for commands.            |
| `play`           | Playback state changed to playing.                 |
| `pause`          | Playback state changed to paused.                  |
| `seeked`         | Playback completed a seek.                         |
| `progress`       | Playing-state snapshot emitted every five seconds. |
| `ended`          | The current episode finished.                      |
| `providerchange` | The active language or provider changed.           |
| `settingschange` | A player preference changed.                       |
| `previous`       | The viewer requested previous-episode navigation.  |
| `next`           | The viewer requested next-episode navigation.      |
| `command-result` | Response matched to a command `requestId`.         |
| `error`          | Media playback encountered an error.               |

## 4\. PostMessage

### Message Structure

Commands are sent to the iframe using the following structure:

javascript

```javascript
{
  source: "aniembed",
  version: 1,
  type: "command",
  name: "COMMAND_NAME",
  requestId: "UNIQUE_REQUEST_ID",
  data: {}
}
```

Include `requestId` to receive a matching `command-result` response.

### Available Commands

| Command           | Data                                               | Description                    |
| ----------------- | -------------------------------------------------- | ------------------------------ |
| `play`            | None                                               | Start playback.                |
| `pause`           | None                                               | Pause playback.                |
| `seek`            | `{ time: number }`                                 | Seek to a specific timestamp.  |
| `setVolume`       | `{ volume: 0..1 }`                                 | Set player volume.             |
| `setMuted`        | `{ muted: boolean }`                               | Enable or disable mute.        |
| `setPlaybackRate` | `{ rate: 0.25..2 }`                                | Set playback speed.            |
| `setProvider`     | `{ language: 'sub' \| 'dub', providerId: string }` | Change language and provider.  |
| `getState`        | None                                               | Retrieve current player state. |

## 5\. Parent Window Integration

### HTML

HTMLWrap linesCopy codePreview

```html
<iframe
  id="anime-player"
  src="https://aniembed.se/e/151807/1?lang=sub&hasPrev=1&hasNext=1"
  width="100%"
  height="500"
  allowfullscreen
  allow="autoplay; fullscreen; picture-in-picture"
></iframe>
```

### JavaScript

javascript

```javascript
const player = document.querySelector("#anime-player");
const playerOrigin = new URL(player.src).origin;
const pending = new Map();

window.addEventListener("message", (event) => {
  const message = event.data;

  if (
    event.source !== player.contentWindow ||
    event.origin !== playerOrigin ||
    message?.source !== "aniembed"
  )
    return;

  if (message.name === "command-result" && message.requestId) {
    const request = pending.get(message.requestId);

    if (request) {
      pending.delete(message.requestId);

      message.data.ok
        ? request.resolve(message.data.state)
        : request.reject(message.data.error);
    }
  }

  if (["progress", "pause", "ended"].includes(message.name)) {
    saveWatchHistory(message.data);
  }

  if (message.name === "next" || message.name === "previous") {
    player.src = getEpisodeUrl(message.name);
  }
});
```

## 6\. Sending Commands

javascript

```javascript
function sendCommand(name, data = {}) {
  const requestId = crypto.randomUUID();

  const promise = new Promise((resolve, reject) => {
    pending.set(requestId, { resolve, reject });
  });

  player.contentWindow?.postMessage(
    {
      source: "aniembed",
      version: 1,
      type: "command",
      name,
      requestId,
      data,
    },
    playerOrigin,
  );

  return promise;
}
```

### Command Examples

**Play:**

javascript

```javascript
await sendCommand("play");
```

**Pause:**

javascript

```javascript
await sendCommand("pause");
```

**Seek to 145 seconds:**

javascript

```javascript
await sendCommand("seek", {
  time: 145,
});
```

**Set volume:**

javascript

```javascript
await sendCommand("setVolume", {
  volume: 0.5,
});
```

**Mute player:**

javascript

```javascript
await sendCommand("setMuted", {
  muted: true,
});
```

**Set playback speed:**

javascript

```javascript
await sendCommand("setPlaybackRate", {
  rate: 1.5,
});
```

**Change provider:**

javascript

```javascript
await sendCommand("setProvider", {
  language: "sub",
  providerId: "uwu",
});
```

**Get player state:**

javascript

```javascript
const state = await sendCommand("getState");
console.log(state);
```

## 7\. Complete Integration Example

javascript

```javascript
const player = document.querySelector("#anime-player");
const playerOrigin = new URL(player.src).origin;
const pending = new Map();

window.addEventListener("message", (event) => {
  const message = event.data;

  if (
    event.source !== player.contentWindow ||
    event.origin !== playerOrigin ||
    message?.source !== "aniembed"
  )
    return;

  switch (message.name) {
    case "ready":
      console.log("AniEmbed player is ready");
      break;

    case "play":
      console.log("Playback started");
      break;

    case "pause":
      console.log("Playback paused");
      break;

    case "progress":
      console.log("Playback progress:", message.data);
      break;

    case "seeked":
      console.log("Seek completed:", message.data);
      break;

    case "ended":
      console.log("Episode finished");
      break;

    case "providerchange":
      console.log("Provider changed:", message.data);
      break;

    case "settingschange":
      console.log("Settings changed:", message.data);
      break;

    case "next":
    case "previous":
      console.log("Episode navigation:", message.name);
      break;

    case "error":
      console.error("Player error:", message.data);
      break;

    case "command-result": {
      const request = pending.get(message.requestId);

      if (!request) break;

      pending.delete(message.requestId);

      if (message.data.ok) {
        request.resolve(message.data.state);
      } else {
        request.reject(message.data.error);
      }

      break;
    }
  }
});

function sendCommand(name, data = {}) {
  const requestId = crypto.randomUUID();

  const promise = new Promise((resolve, reject) => {
    pending.set(requestId, { resolve, reject });
  });

  player.contentWindow?.postMessage(
    {
      source: "aniembed",
      version: 1,
      type: "command",
      name,
      requestId,
      data,
    },
    playerOrigin,
  );

  return promise;
}

// Usage
await sendCommand("setProvider", {
  language: "sub",
  providerId: "uwu",
});

await sendCommand("seek", {
  time: 145,
});

await sendCommand("play");
```

## 8\. Security and Integration Notes

- Validate `event.origin` before accepting messages.
- Validate `event.source` against the iframe's `contentWindow`.
- Only process messages with `source: 'aniembed'`.
- Use the iframe's exact origin as the `postMessage` target origin.
- Use unique `requestId` values for command-response matching.
- Handle rejected commands and player errors.
- Clear pending requests when the iframe is removed or navigation occurs.
- Do not use wildcard (`*`) as the target origin.

## 9\. Official Resources

- Website: [https://aniembed.se/](https://aniembed.se/)
- Documentation: https://aniembed.se/#docs
- Embed endpoint: `https://aniembed.se/e/{ANILIST_ID}/{EPISODE}`

**End of Documentation**
