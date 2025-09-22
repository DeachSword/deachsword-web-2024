import { Box, Stack, Typography } from "@mui/material"
import React from "react";


export const renderVersionInfo = (version_info: { [key: string]: string }) => {
    return <Box component="section" sx={{ p: 1 }
    } className="bg-rose-900 rounded" >
        <Stack spacing={1}>
            <Typography component="h4" className="text-xl font-bold">Version</Typography>
            {
                Object.keys(version_info).map(mst_name => {
                    return <div>{mst_name} <Typography component="span"
                        className="bg-rose-950 rounded" sx={{ px: 1 }
                        }>v{version_info[mst_name]}</Typography>
                    </div>
                })}
        </Stack>
    </Box>;
}