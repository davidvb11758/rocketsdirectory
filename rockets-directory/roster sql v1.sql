SELECT
  team,
  p_yearsclub,
  trim(
    both ' ' FROM
    concat_ws(
      ' ',
      initcap(lower(trim(p_fname))),
      initcap(lower(trim(p_lname)))
    )
  ) AS player_name,
  concat_ws('/', nullif(trim(p_pos1), ''), nullif(trim(p_pos2), '')) AS positions,
  p_gradyear,
  p_college_commit
FROM app_directory_dev.players
WHERE lower(trim(status)) = 'a'
ORDER BY
  team ASC,
  p_yearsclub ASC,
  p_lname ASC,
  p_fname ASC
LIMIT 100;