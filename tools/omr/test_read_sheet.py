from pathlib import Path
import tempfile
import unittest

import fitz

from read_sheet import align, read_sheet


class SheetReaderTest(unittest.TestCase):
    def test_reads_blank_single_multiple_and_ambiguous_marks(self):
        with tempfile.TemporaryDirectory() as directory:
            blank = Path(directory) / 'blank.pdf'
            scan = Path(directory) / 'filled.pdf'
            self.draw_sheet(blank)
            self.draw_sheet(scan, filled=True)
            result = read_sheet(blank, scan)

        self.assertEqual(result['matched_registration_marks'], 72)
        questions = result['questions']
        self.assertEqual([row['question'] for row in questions], list(range(1, 181)))
        self.assertEqual(questions[0], {
            'question': 1, 'status': 'single', 'marked': ['B'], 'uncertain': [],
        })
        self.assertEqual(questions[44]['status'], 'blank')
        self.assertEqual(questions[45], {
            'question': 46, 'status': 'multiple', 'marked': ['A', 'D'], 'uncertain': [],
        })
        self.assertEqual(questions[179], {
            'question': 180, 'status': 'review', 'marked': [], 'uncertain': ['C'],
        })

    def test_rejects_scan_without_registration_marks(self):
        import numpy as np

        with self.assertRaisesRegex(ValueError, 'Too few registration marks'):
            align(np.zeros((72, 2)), np.empty((0, 2)))

    def draw_sheet(self, path, filled=False):
        marks = {(0, 0, 1): 3.0, (1, 0, 0): 3.0,
                 (1, 0, 3): 3.0, (3, 44, 2): 1.0}
        with fitz.open() as document:
            page = document.new_page(width=595, height=842)
            for column in range(6):
                for line in range(12):
                    x, y = 73 + 90*column, 110 + 56*line
                    page.draw_rect(fitz.Rect(x-3.75, y-3.75, x+3.75, y+3.75), color=None, fill=(0, 0, 0))
            for block in range(4):
                for row in range(45):
                    for option in range(4):
                        x = 190 + 90*block + 11*option
                        y = 134 + 12*row + 8*(row//5)
                        page.draw_circle((x, y), 3.75, color=(0, 0, 0), width=0.65)
                        radius = marks.get((block, row, option))
                        if filled and radius:
                            page.draw_circle((x, y), radius, color=None, fill=(0, 0, 0))

            document.save(path)


if __name__ == '__main__':
    unittest.main()
