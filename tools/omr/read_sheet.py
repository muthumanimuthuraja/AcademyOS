"""Read response bubbles from a registered 180-question OMR template and scan."""

import argparse
from collections import defaultdict
import json
from pathlib import Path

import fitz
import numpy as np
from scipy import ndimage
from scipy.spatial import cKDTree

RENDER_SCALE = 3
MIN_MATCHED_MARKS = 65
OPTION_LABELS = 'ABCD'


def read_template(path):
    with fitz.open(path) as document:
        require_one_page(document)
        marks = []
        columns = defaultdict(list)
        for drawing in document[0].get_drawings():
            rect = drawing['rect']
            if not (7 < rect.width < 8 and 7 < rect.height < 8):
                continue

            center = ((rect.x0 + rect.x1) / 2, (rect.y0 + rect.y1) / 2)
            shape = drawing['items'][0][0]
            if drawing['type'] == 'f' and shape == 're':
                marks.append(center)
            elif drawing['type'] == 's' and shape == 'c':
                columns[round(center[0], 2)].append(center)

    answer_columns = [
        sorted(points, key=lambda point: point[1])
        for _, points in sorted(columns.items())
        if len(points) == 45
    ]
    if len(marks) != 72 or len(answer_columns) != 16:
        raise ValueError('Expected 72 registration marks and four blocks of 45 questions on the blank template.')

    blocks = np.array(answer_columns).reshape(4, 4, 45, 2)
    if not np.allclose(blocks[:, :, :, 1], blocks[:, :1, :, 1], atol=0.1):
        raise ValueError('The answer options are not aligned in the blank template.')

    return np.array(marks), blocks.transpose(0, 2, 1, 3).reshape(180, 4, 2)


def require_one_page(document):
    if document.needs_pass or len(document) != 1:
        raise ValueError('Use an unlocked, single-page PDF for each sheet.')


def read_pixels(path):
    with fitz.open(path) as document:
        require_one_page(document)
        page = document[0]
        if not (530 <= page.rect.width <= 650 and 750 <= page.rect.height <= 930):
            raise ValueError('Use a portrait A4 scan with the complete registration grid in view.')
        pixmap = page.get_pixmap(
            matrix=fitz.Matrix(RENDER_SCALE, RENDER_SCALE), colorspace=fitz.csGRAY,
        )
        return np.frombuffer(pixmap.samples, dtype=np.uint8).reshape(pixmap.height, pixmap.width)


def locate_squares(pixels):
    labels, _ = ndimage.label(pixels < 100)
    candidates = []
    for index, box in enumerate(ndimage.find_objects(labels), 1):
        if box is None:
            continue

        y, x = box
        if not (16 <= x.stop - x.start <= 28 and 16 <= y.stop - y.start <= 28):
            continue

        component = labels[box] == index
        if component.mean() >= 0.80:
            dy, dx = ndimage.center_of_mass(component)
            candidates.append((x.start + dx, y.start + dy))

    return np.array(candidates).reshape(-1, 2)


def project(points, transform):
    homogeneous = np.column_stack([points, np.ones(len(points))])
    result = homogeneous @ transform.T
    return result[:, :2] / result[:, 2:]


def fit_projective(source, destination):
    design, objectives = [], []
    for (x, y), (u, v) in zip(source, destination):
        design.extend([[x, y, 1, 0, 0, 0, -u*x, -u*y],
                       [0, 0, 0, x, y, 1, -v*x, -v*y]])
        objectives.extend([u, v])

    values = np.linalg.lstsq(design, objectives, rcond=None)[0]
    return np.append(values, 1).reshape(3, 3)


def align(marks, candidates):
    if len(candidates) < MIN_MATCHED_MARKS:
        raise ValueError('Too few registration marks are visible. Rescan the complete page.')

    lower = marks.min(axis=0)
    ratios = np.ptp(candidates, axis=0) / np.ptp(marks, axis=0)
    transform = np.eye(3)
    transform[0, 0], transform[1, 1] = ratios
    transform[:2, 2] = candidates.min(axis=0) - lower * ratios
    tree = cKDTree(candidates)
    for cutoff in (85, 42, 20, 11):
        distances, indices = tree.query(project(marks, transform))
        included = distances < cutoff
        if included.sum() < MIN_MATCHED_MARKS or len(set(indices[included])) != included.sum():
            raise ValueError('The scan could not be aligned reliably. Rescan in portrait orientation.')
        transform = fit_projective(marks[included], candidates[indices[included]])

    distances, indices = tree.query(project(marks, transform))
    included = distances < 11
    matched = int(included.sum())
    if matched < MIN_MATCHED_MARKS or len(set(indices[included])) != matched:
        raise ValueError('Too few unique registration marks matched after alignment.')

    return transform, matched


def measure_bubbles(pixels, centers):
    radius = 6
    dy, dx = np.mgrid[-radius:radius+1, -radius:radius+1]
    disk = dx*dx + dy*dy <= radius**2
    values = []
    for x, y in centers:
        x, y = round(x), round(y)
        if not (radius <= x < pixels.shape[1] - radius and radius <= y < pixels.shape[0] - radius):
            raise ValueError('A bubble is outside the scan. Rescan the complete page.')
        patch = pixels[y-radius:y+radius+1, x-radius:x+radius+1]
        values.append(float((patch[disk] < 130).mean()))

    return np.array(values).reshape(-1, 4)


def classify(coverage):
    marked = [letter for letter, strength in zip(OPTION_LABELS, coverage) if strength >= 0.54]
    uncertain = [letter for letter, strength in zip(OPTION_LABELS, coverage) if 0.13 < strength < 0.54]
    if uncertain:
        status = 'review'
    elif len(marked) > 1:
        status = 'multiple'
    elif marked:
        status = 'single'
    else:
        status = 'blank'

    return {'status': status, 'marked': marked, 'uncertain': uncertain}


def read_sheet(template, scan):
    marks, questions = read_template(template)
    pixels = read_pixels(scan)
    transform, matched = align(marks, locate_squares(pixels))
    centers = project(questions.reshape(-1, 2), transform)
    outcomes = [
        {'question': number, **classify(coverage)}
        for number, coverage in enumerate(measure_bubbles(pixels, centers), start=1)
    ]

    return {'matched_registration_marks': matched, 'questions': outcomes}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('template', type=Path, help='Blank vector PDF used to print the sheets')
    parser.add_argument('scan', type=Path, help='PDF of a filled sheet using the same template')
    options = parser.parse_args()
    try:
        report = read_sheet(options.template, options.scan)
    except (ValueError, OSError, fitz.FileDataError) as exc:
        parser.exit(2, f'OMR review required: {exc}\n')
    print(json.dumps(report))


if __name__ == '__main__':
    main()
