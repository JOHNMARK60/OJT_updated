<?php

function pdf_clean_text($value) {
    $text = trim(preg_replace('/\s+/', ' ', str_replace(["\r", "\n", "\t"], ' ', (string)$value)));
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }
    return preg_replace('/[^\x20-\x7E]/', '', $text);
}

function pdf_escape_text($value) {
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], pdf_clean_text($value));
}

function pdf_text($x, $y, $size, $text, $font = 'F1') {
    return 'BT /' . $font . ' ' . $size . ' Tf ' . number_format($x, 2, '.', '') . ' ' . number_format($y, 2, '.', '') . ' Td (' . pdf_escape_text($text) . ") Tj ET\n";
}

function pdf_center_text($y, $size, $text, $font = 'F1', $pageWidth = 595.28) {
    $approxWidth = strlen(pdf_clean_text($text)) * $size * 0.48;
    $x = max(36, ($pageWidth - $approxWidth) / 2);
    return pdf_text($x, $y, $size, $text, $font);
}

function pdf_line($x1, $y1, $x2, $y2) {
    return number_format($x1, 2, '.', '') . ' ' . number_format($y1, 2, '.', '') . ' m ' . number_format($x2, 2, '.', '') . ' ' . number_format($y2, 2, '.', '') . " l S\n";
}

function pdf_cell_text($x, $y, $width, $size, $text, $font = 'F1') {
    $clean = pdf_clean_text($text);
    $approxWidth = strlen($clean) * $size * 0.48;
    $textX = $x + max(2, ($width - $approxWidth) / 2);
    return pdf_text($textX, $y, $size, $clean, $font);
}

function pdf_document($content) {
    $objects = [];
    $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>";
    $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
    $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
    $objects[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream";

    $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
    $offsets = [0];

    foreach ($objects as $index => $object) {
        $offsets[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    for ($i = 1; $i <= count($objects); $i++) {
        $pdf .= str_pad((string)$offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    return $pdf;
}

function pdf_download($filename, $content) {
    $pdf = pdf_document($content);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    header('Content-Length: ' . strlen($pdf));
    header('Cache-Control: private, max-age=0, must-revalidate');
    echo $pdf;
    exit();
}

function pdf_fit_text($text, $maxChars) {
    $text = pdf_clean_text($text);
    return strlen($text) > $maxChars ? substr($text, 0, max(0, $maxChars - 3)) . '...' : $text;
}

function pdf_time_label($value) {
    if (!$value) {
        return '';
    }
    $time = strtotime((string)$value);
    return $time ? date('h:i A', $time) : pdf_clean_text($value);
}

function pdf_duration_label($minutes) {
    if (function_exists('dtr_format_minutes')) {
        return dtr_format_minutes($minutes);
    }

    $minutes = max(0, (int)$minutes);
    $hours = intdiv($minutes, 60);
    $remaining = $minutes % 60;
    $parts = [];
    if ($hours > 0) {
        $parts[] = $hours . ' ' . ($hours === 1 ? 'hr' : 'hrs');
    }
    if ($remaining > 0 || !$parts) {
        $parts[] = $remaining . ' ' . ($remaining <= 1 ? 'min' : 'mins');
    }
    return implode(' ', $parts);
}

function dtr_pdf_download($filename, array $student, $monthLabel, array $rows, $totalHours, $statusLabel) {
    $content = "0.55 w\n";
    $content .= pdf_center_text(812, 8, 'OJT Attendance Monitoring System', 'F2');
    $content .= pdf_center_text(797, 14, 'Daily Time Record', 'F2');
    $content .= pdf_center_text(780, 8, 'For the month of ' . $monthLabel);

    $content .= pdf_text(42, 744, 7.5, 'Student Name:', 'F2') . pdf_text(122, 744, 7.5, $student['name'] ?? '');
    $content .= pdf_line(120, 741, 286, 741);
    $content .= pdf_text(330, 744, 7.5, 'Student ID:', 'F2') . pdf_text(400, 744, 7.5, $student['student_id'] ?? ($student['id'] ?? ''));
    $content .= pdf_line(398, 741, 553, 741);
    $content .= pdf_text(42, 725, 7.5, 'Course:', 'F2') . pdf_text(122, 725, 7.5, $student['course'] ?? '');
    $content .= pdf_line(120, 722, 286, 722);
    $content .= pdf_text(330, 725, 7.5, 'Major:', 'F2') . pdf_text(400, 725, 7.5, $student['major'] ?? '');
    $content .= pdf_line(398, 722, 553, 722);

    $x = 36;
    $top = 692;
    $headerOneH = 16;
    $headerTwoH = 16;
    $headerH = $headerOneH + $headerTwoH;
    $rowH = 11.8;
    $totalH = 16;
    $rowCount = max(1, count($rows));
    $widths = [30, 54, 54, 54, 54, 58, 58, 162];
    $tableW = array_sum($widths);
    $headerSplitY = $top - $headerOneH;
    $bodyTop = $top - $headerH;
    $totalTop = $bodyTop - ($rowCount * $rowH);
    $bottom = $totalTop - $totalH;
    $amStartX = $x + $widths[0];
    $pmEndX = $x + array_sum(array_slice($widths, 0, 5));

    $content .= pdf_line($x, $top, $x + $tableW, $top);
    $content .= pdf_line($amStartX, $headerSplitY, $pmEndX, $headerSplitY);
    $content .= pdf_line($x, $bodyTop, $x + $tableW, $bodyTop);
    $content .= pdf_line($x, $totalTop, $x + $tableW, $totalTop);
    $content .= pdf_line($x, $bottom, $x + $tableW, $bottom);

    $boundaries = [$x];
    $cursorX = $x;
    foreach ($widths as $width) {
        $cursorX += $width;
        $boundaries[] = $cursorX;
    }

    foreach ($boundaries as $index => $boundaryX) {
        $startY = in_array($index, [2, 4], true) ? $headerSplitY : $top;
        $content .= pdf_line($boundaryX, $startY, $boundaryX, $bottom);
    }

    $content .= pdf_cell_text($boundaries[0], $top - 20, $widths[0], 6.4, 'Day', 'F2');
    $content .= pdf_cell_text($boundaries[1], $top - 10, $widths[1] + $widths[2], 6.8, 'AM', 'F2');
    $content .= pdf_cell_text($boundaries[3], $top - 10, $widths[3] + $widths[4], 6.8, 'PM', 'F2');
    $content .= pdf_cell_text($boundaries[5], $top - 20, $widths[5], 6.4, 'Rendered', 'F2');
    $content .= pdf_cell_text($boundaries[6], $top - 20, $widths[6], 6.4, 'Status', 'F2');
    $content .= pdf_cell_text($boundaries[7], $top - 20, $widths[7], 6.4, 'Remarks', 'F2');

    $content .= pdf_cell_text($boundaries[1], $bodyTop + 5, $widths[1], 5.7, 'Arrival', 'F2');
    $content .= pdf_cell_text($boundaries[2], $bodyTop + 5, $widths[2], 5.7, 'Departure', 'F2');
    $content .= pdf_cell_text($boundaries[3], $bodyTop + 5, $widths[3], 5.7, 'Arrival', 'F2');
    $content .= pdf_cell_text($boundaries[4], $bodyTop + 5, $widths[4], 5.7, 'Departure', 'F2');

    foreach (array_values($rows) as $index => $row) {
        $rowTop = $bodyTop - ($index * $rowH);
        $rowBottom = $rowTop - $rowH;
        $content .= pdf_line($x, $rowBottom, $x + $tableW, $rowBottom);
        $day = $row['day'] ?? ($index + 1);
        $values = [
            $day,
            $row['am_in'] ?? '',
            $row['am_out'] ?? '',
            $row['pm_in'] ?? '',
            $row['pm_out'] ?? '',
            (isset($row['minutes']) && (!empty($row['has_log']) || (int)$row['minutes'] > 0)) ? pdf_duration_label((int)$row['minutes']) : '',
            $row['status'] ?? '',
            pdf_fit_text($row['remarks'] ?? '', 39),
        ];
        foreach ($values as $index => $value) {
            $size = $index === 7 ? 5.4 : 5.6;
            $font = in_array($index, [0, 5], true) ? 'F2' : 'F1';
            $content .= pdf_cell_text($boundaries[$index], $rowBottom + 3.8, $widths[$index], $size, (string)$value, $font);
        }
    }

    $totalMinutes = function_exists('dtr_minutes_from_hours') ? dtr_minutes_from_hours($totalHours) : (int)round(((float)$totalHours) * 60);
    $content .= pdf_cell_text($x, $bottom + 5, array_sum(array_slice($widths, 0, 5)), 6.2, 'Monthly Total Rendered Time', 'F2');
    $content .= pdf_cell_text($boundaries[5], $bottom + 5, $widths[5], 6.2, pdf_duration_label($totalMinutes), 'F2');

    $content .= pdf_text(42, 145, 8.5, 'I certify that the entries above are true and correct based on the trainee records submitted through the OJT Digital Logbook System.');
    $content .= pdf_line(62, 82, 250, 82);
    $content .= pdf_line(345, 82, 533, 82);
    $content .= pdf_center_text(68, 8, strtoupper($student['name'] ?? 'Student Trainee'), 'F2', 310);
    $content .= pdf_text(100, 54, 7, 'Student Trainee Signature / Date');
    $content .= pdf_text(390, 68, 8, 'OJT Supervisor', 'F2');
    $content .= pdf_text(388, 54, 7, 'Supervisor/Admin Signature / Date');
    $content .= pdf_center_text(26, 7, 'Generated on ' . date('F d, Y h:i A') . ' | ' . $statusLabel . ' logs');

    pdf_download($filename, $content);
}

function dtr_summary_pdf_download($filename, $title, array $rows, $totalHours) {
    $content = "0.7 w\n";
    $content .= pdf_center_text(800, 17, $title, 'F2');
    $content .= pdf_center_text(780, 9, 'OJT Digital Logbook DTR Summary');

    $x = 36;
    $top = 740;
    $rowH = 18;
    $widths = [130, 90, 75, 55, 70, 103];
    $headers = ['Student', 'Course', 'Date', 'Rendered', 'Status', 'Remarks'];
    $tableW = array_sum($widths);
    $maxRows = min(count($rows), 30);
    $bottom = $top - (($maxRows + 2) * $rowH);

    $content .= pdf_line($x, $top, $x + $tableW, $top);
    $cursorX = $x;
    foreach ($widths as $width) {
        $content .= pdf_line($cursorX, $top, $cursorX, $bottom);
        $cursorX += $width;
    }
    $content .= pdf_line($x + $tableW, $top, $x + $tableW, $bottom);

    $cursorX = $x;
    foreach ($headers as $index => $header) {
        $content .= pdf_text($cursorX + 3, $top - 12, 8, $header, 'F2');
        $cursorX += $widths[$index];
    }
    $content .= pdf_line($x, $top - $rowH, $x + $tableW, $top - $rowH);

    for ($i = 0; $i < $maxRows; $i++) {
        $rowTop = $top - (($i + 1) * $rowH);
        $rowBottom = $rowTop - $rowH;
        $content .= pdf_line($x, $rowBottom, $x + $tableW, $rowBottom);
        $row = $rows[$i];
        $values = [
            pdf_fit_text($row['name'] ?? '', 24),
            pdf_fit_text($row['course'] ?? '', 16),
            !empty($row['log_date']) ? date('M d, Y', strtotime($row['log_date'])) : '',
            pdf_duration_label(function_exists('dtr_log_rendered_minutes') ? dtr_log_rendered_minutes($row) : (int)round(((float)($row['hours_rendered'] ?? 0)) * 60)),
            $row['status'] ?? '',
            pdf_fit_text($row['admin_comment'] ?? '', 20),
        ];
        $cursorX = $x;
        foreach ($values as $index => $value) {
            $content .= pdf_text($cursorX + 3, $rowBottom + 6, 7, (string)$value);
            $cursorX += $widths[$index];
        }
    }

    $totalMinutes = function_exists('dtr_minutes_from_hours') ? dtr_minutes_from_hours($totalHours) : (int)round(((float)$totalHours) * 60);
    $content .= pdf_text(36, $bottom - 24, 10, 'Total Rendered Time: ' . pdf_duration_label($totalMinutes), 'F2');
    if (count($rows) > $maxRows) {
        $content .= pdf_text(36, $bottom - 42, 8, 'Showing first ' . $maxRows . ' records. Use filters to narrow the report.');
    }
    $content .= pdf_center_text(26, 7, 'Generated on ' . date('F d, Y h:i A'));

    pdf_download($filename, $content);
}
