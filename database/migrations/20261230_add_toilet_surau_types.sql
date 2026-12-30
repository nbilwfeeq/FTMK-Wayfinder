-- FTMK Wayfinder: add toilet and surau facility types
ALTER TABLE facilities
    MODIFY facility_type ENUM(
        'lecture','lab','research_lab','studio','meeting',
        'common_area','recreation','toilet','surau','other'
    ) NOT NULL;
