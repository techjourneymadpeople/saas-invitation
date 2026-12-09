import './bootstrap';

import Alpine from 'alpinejs';
import TomSelect from 'tom-select';
import { Grid } from 'gridjs';
import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';

window.Alpine = Alpine;
window.TomSelect = TomSelect;
window.Grid = Grid;
window.TipTapEditor = Editor;
window.TipTapStarterKit = StarterKit;

Alpine.start();
