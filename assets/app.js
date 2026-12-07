import { registerReactControllerComponents } from '@symfony/ux-react';
import { components } from './react/components.js';
import './stimulus_bootstrap.js';
import './styles/app.css';
import './turbo.js';

registerReactControllerComponents(components);
