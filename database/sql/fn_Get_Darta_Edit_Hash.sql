/*
 * dbo.fn_Get_Darta_Edit_Hash
 * ---------------------------------------------------------------------------
 * Returns a SHA2-256 "row version" (64 hex characters) of a Darta_SEBON
 * record's values. The edit screen reads it with the record
 * (usp_Get_Darta_For_Edit_SEBON) and sends it back on save;
 * usp_Update_Darta_SEBON recomputes it under UPDLOCK and refuses the save if
 * the record changed in the meantime (lost-update protection).
 *
 * Darta_SEBON has no rowversion column and must not be altered, so the hash
 * is computed from the values. Pure function: it reads no table.
 *
 * ACID: read-only (Isolation helper for usp_Update_Darta_SEBON).
 * Error numbers: none.
 */
CREATE FUNCTION dbo.fn_Get_Darta_Edit_Hash
(
    @fiscal_year_master_id INT,
    @DARTA_NUMBER          INT,
    @DARTA_MITI            DATE,
    @DARTA_PATRA_SANKHYA   NVARCHAR(255),
    @DARTA_PATRA_MITI      DATE,
    @OfficeList_id         INT,
    @darta_subject         NVARCHAR(500)
)
RETURNS CHAR(64)
WITH SCHEMABINDING
AS
BEGIN
    DECLARE @sep NCHAR(1) = NCHAR(31);   -- unit separator: cannot be typed into the form

    RETURN CONVERT(CHAR(64), HASHBYTES('SHA2_256', CONCAT(
        @fiscal_year_master_id,                    @sep,
        @DARTA_NUMBER,                             @sep,
        CONVERT(CHAR(10), @DARTA_MITI, 23),        @sep,
        @DARTA_PATRA_SANKHYA,                      @sep,
        CONVERT(CHAR(10), @DARTA_PATRA_MITI, 23),  @sep,
        @OfficeList_id,                            @sep,
        @darta_subject
    )), 2);
END
