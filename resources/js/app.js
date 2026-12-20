/*
 * Aset untuk semua halaman yang memakai layout.master.
 *
 * Library dulu dimuat dari folder public/ dan CDN; sekarang dari npm dan
 * dibundel Vite. Yang dipakai script di halaman dipasang di window, jadi
 * script halaman tidak perlu berubah selain menjadi <script type="module">.
 */
import $ from './jquery-global';
import 'bootstrap';
import PerfectScrollbar from 'perfect-scrollbar';
import 'datatables.net-dt';
import select2 from 'select2';
import 'jquery-datetimepicker';
import Pikaday from 'pikaday';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

select2(window, $);

window.PerfectScrollbar = PerfectScrollbar;
window.Pikaday = Pikaday;
window.Chart = Chart;
window.Swal = Swal;

// Script tema Purple Admin (sidebar, tombol menu).
import './template/off-canvas';
import './template/hoverable-collapse';
import './template/misc';

import { pasangFlash, pasangHapus } from './siakad';
import { pasangFormNilai } from './form-nilai';

pasangFlash();
pasangHapus();
pasangFormNilai();
