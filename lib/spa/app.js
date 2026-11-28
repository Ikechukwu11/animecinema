import { SPA } from './core/spa.js';

import Navigation from './plugins/navigation.js';
import Interactions from './plugins/interactions.js';
import Lifecycle from './plugins/lifecycle.js';

SPA.use(Navigation);
SPA.use(Interactions);
SPA.use(Lifecycle);