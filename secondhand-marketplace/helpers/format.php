<?php

function rupiah($number)
{
  return 'Rp' . number_format($number, 0, ',', '.');
}

function formatTanggal($datetime)
{
  if (!$datetime) {
    return '-';
  }

  return date('d-m-Y H:i', strtotime($datetime));
}

function statusLabel($status)
{
  return ucwords(str_replace('_', ' ', $status));
}
