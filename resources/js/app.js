/*
 * Aset untuk semua halaman yang memakai layout.master. Library yang dipakai
 * script di halaman dipasang di window, jadi script halaman cukup ditulis
 * sebagai <script type="module">.
 */
import $ from './jquery-global';
import './datatables';
import select2 from 'select2';
import 'jquery-datetimepicker';
import Pikaday from 'pikaday';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

select2(window, $);

// Huruf dan warna grafik mengikuti tema.
Chart.defaults.font.family = "'Inter Variable', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#6b7280';

window.Pikaday = Pikaday;
window.Chart = Chart;
window.Swal = Swal;

import { pasangFlash, pasangHapus } from './siakad';
import { pasangFormNilai } from './form-nilai';
import { pasangLayout } from './layout';
import { pasangPushOrtu } from './push-ortu';

pasangLayout();
pasangFlash();
pasangHapus();
pasangFormNilai();
pasangPushOrtu();
